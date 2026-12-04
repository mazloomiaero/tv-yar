<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlockedIpRequest;
use App\Http\Requests\Admin\UpdateIpGuardRulesRequest;
use App\Support\IpGuardSettingsStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function edit(IpGuardSettingsStore $store): View
    {
        $settings = $store->resolved();

        return view('admin.security.edit', [
            'title' => 'امنیت سایت',
            'blocked' => $settings['blocked'],
            'paths' => implode("\n", $settings['paths']),
            'passwordAttempts' => $settings['password_attempts'],
            'usernames' => implode("\n", $settings['usernames']),
        ]);
    }

    public function updateRules(UpdateIpGuardRulesRequest $request, IpGuardSettingsStore $store): RedirectResponse
    {
        $store->saveRules($request->validated());

        return redirect()
            ->route('admin.security.edit')
            ->with('status', 'قوانین بلاک ذخیره شد.');
    }

    public function storeIp(StoreBlockedIpRequest $request, IpGuardSettingsStore $store): RedirectResponse
    {
        $ip = trim((string) $request->validated('ip'));
        $selfIp = (string) $request->ip();

        if ($ip === $selfIp) {
            return redirect()
                ->route('admin.security.edit')
                ->withErrors(['ip' => 'آی‌پی همین نشست خودتان را نمی‌توان بلاک کرد.']);
        }

        $store->block(
            $ip,
            (string) ($request->validated('reason') ?: 'بلاک دستی'),
            'manual',
        );

        return redirect()
            ->route('admin.security.edit')
            ->with('status', 'آی‌پی بلاک شد.');
    }

    public function destroyIp(Request $request, IpGuardSettingsStore $store): RedirectResponse
    {
        $ip = trim((string) $request->input('ip', ''));
        if ($ip !== '') {
            $store->release($ip);
        }

        return redirect()
            ->route('admin.security.edit')
            ->with('status', 'بلاک آی‌پی برداشته شد.');
    }
}
