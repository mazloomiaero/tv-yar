<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Lightweight port of Roham backoffice IP guard rules (no site_visits table).
 */
final class IpGuard
{
    public function __construct(private readonly IpGuardSettingsStore $store) {}

    public function shouldSkip(Request $request): bool
    {
        if ($request->isMethod('OPTIONS')) {
            return true;
        }

        $path = strtolower($request->path());
        if ($path === 'up') {
            return true;
        }

        return (bool) preg_match('/\.(css|js|map|png|jpe?g|gif|webp|svg|ico|woff2?|ttf)$/i', $path);
    }

    public function isBlocked(string $ip): bool
    {
        return $this->store->isBlocked($ip);
    }

    public function skipsAutoBlock(Request $request): bool
    {
        $user = $request->user('web');

        return $user instanceof User && $user->hasRole(RoleName::CompanyAdmin);
    }

    public function enforcePathRules(Request $request): void
    {
        if ($this->shouldSkip($request) || $this->skipsAutoBlock($request)) {
            return;
        }

        $ip = (string) $request->ip();
        if ($ip === '' || $this->isBlocked($ip)) {
            return;
        }

        $matched = $this->store->matchedPath($request->path());
        if ($matched === null) {
            return;
        }

        $this->store->block($ip, 'مسیر ممنوع: '.$matched, 'path');
    }

    public function noteFailedPassword(string $ip, string $username, ?Request $request = null): void
    {
        if ($ip === '' || $this->isBlocked($ip)) {
            return;
        }
        if ($request instanceof Request && $this->skipsAutoBlock($request)) {
            return;
        }

        if ($this->store->usernameIsTrap($username)) {
            $this->store->block($ip, 'نام کاربری ممنوع: '.$username, 'username');

            return;
        }

        $limit = $this->store->resolved()['password_attempts'];
        if ($limit < 1) {
            return;
        }

        $key = 'ip-guard:fail:'.$ip;
        Cache::add($key, 0, now()->addMinutes(30));
        $count = (int) Cache::increment($key);

        if ($count >= $limit) {
            $this->store->block($ip, 'رمز عبور '.$limit.' بار اشتباه زده شد', 'password');
            Cache::forget($key);
        }
    }

    public function clearFailedPassword(string $ip): void
    {
        if ($ip !== '') {
            Cache::forget('ip-guard:fail:'.$ip);
        }
    }
}
