<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Support\IpGuard;
use App\Support\StaffHome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class LoginInternalUser
{
    public function __construct(
        private StaffHome $staffHome,
        private IpGuard $ipGuard,
    ) {}

    /**
     * @param  array{username: string, password: string}  $credentials
     */
    public function execute(array $credentials, ?Request $request = null): User
    {
        $ip = (string) ($request?->ip() ?? '');
        $authenticated = Auth::guard('web')->attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
        ]);

        if (! $authenticated) {
            Log::notice('Internal login failed.', [
                'username' => $credentials['username'],
            ]);
            $this->ipGuard->noteFailedPassword($ip, (string) $credentials['username'], $request);
            $this->fail();
        }

        Auth::guard('customer')->logout();

        /** @var User $user */
        $user = Auth::guard('web')->user();

        if ($this->staffHome->routeName($user) === null) {
            Auth::guard('web')->logout();
            $this->ipGuard->noteFailedPassword($ip, (string) $credentials['username'], $request);
            $this->fail();
        }

        $this->ipGuard->clearFailedPassword($ip);

        return $user;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages([
            'username' => __('These credentials do not match our records.'),
        ]);
    }
}
