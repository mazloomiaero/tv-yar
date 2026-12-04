<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Models\SmsMessage;
use App\Support\FarazSmsCredentialsStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class FarazSmsClient
{
    public function __construct(
        private FarazSmsCredentialsStore $credentials,
        private SmsMessageRecorder $recorder,
    ) {}

    /**
     * @param  array{
     *     purpose?: string,
     *     audience?: string|null,
     *     related_type?: string|null,
     *     related_id?: int|null,
     *     meta?: array<string, mixed>
     * }  $context
     */
    public function sendPatternOtp(string $mobile, string $code, array $context = []): void
    {
        if (! $this->credentials->isReadyForPattern()) {
            throw new RuntimeException('FarazSMS pattern send is not configured.');
        }

        $resolved = $this->credentials->resolved();

        $this->sendPattern(
            $mobile,
            $resolved['pattern_code'],
            [$resolved['otp_param'] => $code],
            [
                'purpose' => $context['purpose'] ?? SmsMessage::PURPOSE_OTP,
                'audience' => $context['audience'] ?? null,
                'related_type' => $context['related_type'] ?? null,
                'related_id' => $context['related_id'] ?? null,
                'meta' => $context['meta'] ?? [],
                'redact_attribute_values' => true,
            ],
        );
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  array{
     *     purpose?: string,
     *     audience?: string|null,
     *     related_type?: string|null,
     *     related_id?: int|null,
     *     meta?: array<string, mixed>,
     *     redact_attribute_values?: bool
     * }  $context
     */
    public function sendPattern(string $mobile, string $patternCode, array $attributes, array $context = []): void
    {
        if (! $this->credentials->hasApiKey()) {
            throw new RuntimeException('FarazSMS API key is not configured.');
        }

        $patternCode = trim($patternCode);
        if ($patternCode === '') {
            throw new RuntimeException('FarazSMS pattern code is empty.');
        }

        $resolved = $this->credentials->resolved();
        $purpose = (string) ($context['purpose'] ?? 'pattern');
        $audience = isset($context['audience']) ? (string) $context['audience'] : null;
        $relatedType = isset($context['related_type']) ? (string) $context['related_type'] : null;
        $relatedId = isset($context['related_id']) ? (int) $context['related_id'] : null;
        /** @var array<string, mixed> $meta */
        $meta = is_array($context['meta'] ?? null) ? $context['meta'] : [];
        $redact = (bool) ($context['redact_attribute_values'] ?? false);

        try {
            $response = $this->http($resolved['api_key'])
                ->asJson()
                ->post('/ws/v1/sms/pattern', [
                    'code' => $patternCode,
                    'recipient' => $mobile,
                    'attributes' => $attributes,
                    'line_number' => $resolved['line_number'],
                    'number_format' => 'english',
                ])
                ->throw()
                ->json();
        } catch (ConnectionException $exception) {
            $this->recorder->record(
                $mobile,
                $purpose,
                SmsMessage::STATUS_FAILED,
                $audience,
                $patternCode,
                'FarazSMS pattern connection failed.',
                $relatedType,
                $relatedId,
                $this->safeMeta($meta, $attributes, $redact),
            );

            Log::warning('FarazSMS pattern connection failed.', [
                'error' => $exception->getMessage(),
            ]);

            throw new RuntimeException('FarazSMS pattern connection failed.', 0, $exception);
        } catch (RequestException $exception) {
            $this->recorder->record(
                $mobile,
                $purpose,
                SmsMessage::STATUS_FAILED,
                $audience,
                $patternCode,
                'FarazSMS pattern HTTP failed.',
                $relatedType,
                $relatedId,
                [
                    ...$this->safeMeta($meta, $attributes, $redact),
                    'http_status' => $exception->response?->status(),
                ],
            );

            Log::warning('FarazSMS pattern HTTP failed.', [
                'http_status' => $exception->response?->status(),
            ]);

            throw new RuntimeException('FarazSMS pattern HTTP failed.', 0, $exception);
        } catch (Throwable $exception) {
            $this->recorder->record(
                $mobile,
                $purpose,
                SmsMessage::STATUS_FAILED,
                $audience,
                $patternCode,
                $exception->getMessage(),
                $relatedType,
                $relatedId,
                $this->safeMeta($meta, $attributes, $redact),
            );

            throw $exception;
        }

        if (is_array($response) && ($response['status'] ?? null) === 'error') {
            $this->recorder->record(
                $mobile,
                $purpose,
                SmsMessage::STATUS_FAILED,
                $audience,
                $patternCode,
                'FarazSMS pattern rejected.',
                $relatedType,
                $relatedId,
                $this->safeMeta($meta, $attributes, $redact),
            );

            Log::warning('FarazSMS pattern rejected.');

            throw new RuntimeException('FarazSMS pattern rejected.');
        }

        $this->recorder->record(
            $mobile,
            $purpose,
            SmsMessage::STATUS_SENT,
            $audience,
            $patternCode,
            null,
            $relatedType,
            $relatedId,
            $this->safeMeta($meta, $attributes, $redact),
        );
    }

    public function credit(): ?float
    {
        if (! $this->credentials->hasApiKey()) {
            return null;
        }

        $resolved = $this->credentials->resolved();

        try {
            $httpResponse = $this->http($resolved['api_key'])
                ->connectTimeout(5)
                ->timeout(20)
                ->get('/ws/v1/account/balance');
        } catch (ConnectionException $exception) {
            Log::warning('FarazSMS balance connection failed.', [
                'error' => $exception->getMessage(),
            ]);

            return null;
        } catch (Throwable $exception) {
            Log::warning('FarazSMS balance lookup failed.', [
                'error' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($httpResponse->failed()) {
            Log::warning('FarazSMS balance HTTP failed.', [
                'http_status' => $httpResponse->status(),
            ]);

            return null;
        }

        $response = $httpResponse->json();

        if (! is_array($response) || ($response['status'] ?? null) === 'error') {
            Log::warning('FarazSMS balance rejected.', [
                'status' => is_array($response) ? ($response['status'] ?? null) : null,
            ]);

            return null;
        }

        $credit = $this->extractCredit($response['data'] ?? null);

        if ($credit === null) {
            Log::warning('FarazSMS balance payload unrecognized.', [
                'data_keys' => is_array($response['data'] ?? null) ? array_keys($response['data']) : null,
            ]);
        }

        return $credit;
    }

    private function extractCredit(mixed $data): ?float
    {
        if (is_numeric($data)) {
            return (float) $data;
        }

        if (! is_array($data)) {
            return null;
        }

        foreach (['balance_amount', 'credit', 'balance', 'amount', 'wallet', 'balance_count', 'sms_count'] as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) {
                return (float) $data[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>
     */
    private function safeMeta(array $meta, array $attributes, bool $redactValues): array
    {
        $attributeKeys = array_keys($attributes);

        if ($redactValues) {
            return [
                ...$meta,
                'attribute_keys' => $attributeKeys,
            ];
        }

        return [
            ...$meta,
            'attributes' => $attributes,
        ];
    }

    private function http(string $apiKey): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.farazsms.base_url', 'https://api.iranpayamak.com'), '/');

        $options = [
            'force_ip_resolve' => 'v4',
        ];

        $caBundle = trim((string) config('services.farazsms.ca_bundle', ''));
        if ($caBundle !== '' && is_file($caBundle)) {
            $options['verify'] = $caBundle;
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->withHeaders(['Api-Key' => $apiKey])
            ->withOptions($options)
            ->connectTimeout(5)
            ->timeout(20);
    }
}
