<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * IP block list and auto-block rules outside the 41-table schema
 * (same encrypted-file pattern as operational SMS settings).
 */
final class IpGuardSettingsStore
{
    public const PATH = 'ip_guard.json';

    /**
     * @return array{
     *     blocked: list<array{ip: string, reason: string, source: string, blocked_at: string}>,
     *     paths: list<string>,
     *     password_attempts: int,
     *     usernames: list<string>
     * }
     */
    public function resolved(): array
    {
        return $this->readStored();
    }

    public function isBlocked(string $ip): bool
    {
        $ip = trim($ip);
        if ($ip === '') {
            return false;
        }

        foreach ($this->resolved()['blocked'] as $row) {
            if ($row['ip'] === $ip) {
                return true;
            }
        }

        return false;
    }

    public function block(string $ip, string $reason, string $source): void
    {
        $ip = trim($ip);
        if ($ip === '' || $this->isBlocked($ip)) {
            return;
        }

        $current = $this->readStored();
        $current['blocked'][] = [
            'ip' => $ip,
            'reason' => mb_substr(trim($reason), 0, 255),
            'source' => $source,
            'blocked_at' => now()->toIso8601String(),
        ];
        $this->writeStored($current);
    }

    public function release(string $ip): void
    {
        $ip = trim($ip);
        $current = $this->readStored();
        $current['blocked'] = array_values(array_filter(
            $current['blocked'],
            static fn (array $row): bool => $row['ip'] !== $ip,
        ));
        $this->writeStored($current);
    }

    /**
     * @param  array{paths?: mixed, password_attempts?: mixed, usernames?: mixed}  $input
     */
    public function saveRules(array $input): void
    {
        $attempts = (int) ($input['password_attempts'] ?? 0);
        if ($attempts < 0 || $attempts > 30) {
            throw ValidationException::withMessages([
                'password_attempts' => 'تعداد تلاش رمز باید بین ۰ و ۳۰ باشد. صفر یعنی خاموش.',
            ]);
        }

        $current = $this->readStored();
        $current['paths'] = $this->normalizePaths($input['paths'] ?? []);
        $current['password_attempts'] = $attempts;
        $current['usernames'] = $this->normalizeUsernames($input['usernames'] ?? []);
        $this->writeStored($current);
    }

    public function matchedPath(string $path): ?string
    {
        $path = '/'.ltrim($path, '/');
        foreach ($this->resolved()['paths'] as $rule) {
            if ($path === $rule || str_starts_with($path, rtrim($rule, '/').'/')) {
                return $rule;
            }
        }

        return null;
    }

    public function usernameIsTrap(string $username): bool
    {
        $username = mb_strtolower(trim($username));
        if ($username === '') {
            return false;
        }

        foreach ($this->resolved()['usernames'] as $trap) {
            if (mb_strtolower($trap) === $username) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{
     *     blocked: list<array{ip: string, reason: string, source: string, blocked_at: string}>,
     *     paths: list<string>,
     *     password_attempts: int,
     *     usernames: list<string>
     * }
     */
    private function readStored(): array
    {
        $defaults = [
            'blocked' => [],
            'paths' => [],
            'password_attempts' => 0,
            'usernames' => [],
        ];

        if (! Storage::disk('local')->exists(self::PATH)) {
            return $defaults;
        }

        try {
            $decoded = json_decode(Crypt::decryptString(Storage::disk('local')->get(self::PATH)), true);
        } catch (DecryptException|\JsonException) {
            return $defaults;
        }

        if (! is_array($decoded)) {
            return $defaults;
        }

        $blocked = [];
        foreach (($decoded['blocked'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ip = trim((string) ($row['ip'] ?? ''));
            if ($ip === '') {
                continue;
            }
            $blocked[] = [
                'ip' => $ip,
                'reason' => (string) ($row['reason'] ?? ''),
                'source' => (string) ($row['source'] ?? 'manual'),
                'blocked_at' => (string) ($row['blocked_at'] ?? ''),
            ];
        }

        return [
            'blocked' => $blocked,
            'paths' => $this->normalizePaths($decoded['paths'] ?? []),
            'password_attempts' => max(0, min(30, (int) ($decoded['password_attempts'] ?? 0))),
            'usernames' => $this->normalizeUsernames($decoded['usernames'] ?? []),
        ];
    }

    /**
     * @param  array{
     *     blocked: list<array{ip: string, reason: string, source: string, blocked_at: string}>,
     *     paths: list<string>,
     *     password_attempts: int,
     *     usernames: list<string>
     * }  $payload
     */
    private function writeStored(array $payload): void
    {
        Storage::disk('local')->put(
            self::PATH,
            Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
        );
    }

    /**
     * @return list<string>
     */
    private function normalizePaths(mixed $paths): array
    {
        if (is_string($paths)) {
            $paths = preg_split('/\r\n|\r|\n/', $paths) ?: [];
        }
        if (! is_array($paths)) {
            return [];
        }

        $out = [];
        foreach ($paths as $path) {
            $path = trim((string) $path);
            if ($path === '') {
                continue;
            }
            if (! str_starts_with($path, '/')) {
                $path = '/'.$path;
            }
            $path = '/'.trim($path, '/');
            if (in_array($path, ['/admin', '/login', '/logout', '/up'], true) || str_starts_with($path, '/admin/')) {
                continue;
            }
            $out[] = $path === '' ? '/' : $path;
        }

        return array_values(array_unique($out));
    }

    /**
     * @return list<string>
     */
    private function normalizeUsernames(mixed $usernames): array
    {
        if (is_string($usernames)) {
            $usernames = preg_split('/\r\n|\r|\n|,/', $usernames) ?: [];
        }
        if (! is_array($usernames)) {
            return [];
        }

        $out = [];
        foreach ($usernames as $username) {
            $username = trim((string) $username);
            if ($username === '') {
                continue;
            }
            $out[] = $username;
        }

        return array_values(array_unique($out));
    }
}
