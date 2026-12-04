<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Models\SmsMessage;

final class SmsMessageRecorder
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function record(
        string $recipient,
        string $purpose,
        string $status,
        ?string $audience = null,
        ?string $patternCode = null,
        ?string $errorMessage = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        array $meta = [],
    ): SmsMessage {
        return SmsMessage::query()->create([
            'recipient' => $recipient,
            'purpose' => $purpose,
            'audience' => $audience,
            'pattern_code' => $patternCode,
            'status' => $status,
            'error_message' => $errorMessage,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
