<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\UpdateProfileRequest;
use App\Models\User;
use App\Support\LoginAccount;
use App\Support\RoleName;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $this->user($request);
        $user->load('roles');
        $context = $this->panelContext($request);

        return view('staff.profile.edit', [
            'title' => 'پروفایل من',
            'user' => $user,
            'layout' => $context['layout'],
            'updateRoute' => $context['update'],
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        LoginAccount $loginAccount,
    ): RedirectResponse {
        $user = $this->user($request);
        $context = $this->panelContext($request);
        $payload = $request->profilePayload();

        DB::transaction(function () use ($user, $payload, $loginAccount): void {
            $loginAccount->update(
                $user,
                $payload['name'],
                $user->username,
                $payload['password'],
                null,
                $payload['first_name'],
                $payload['last_name'],
                $payload['mobile'],
            );
        });

        return redirect()
            ->route($context['edit'])
            ->with('status', 'پروفایل ذخیره شد.');
    }

    private function user(Request $request): User
    {
        $user = $request->user('web');
        if (! $user instanceof User || ! $user->roles()->whereIn('roles.name', RoleName::staffValues())->exists()) {
            abort(403);
        }

        return $user;
    }

    /**
     * @return array{layout: string, edit: string, update: string}
     */
    private function panelContext(Request $request): array
    {
        return match (true) {
            $request->routeIs('admin.*') => [
                'layout' => 'layouts.admin',
                'edit' => 'admin.profile.edit',
                'update' => 'admin.profile.update',
            ],
            $request->routeIs('operator.*') => [
                'layout' => 'layouts.operator',
                'edit' => 'operator.profile.edit',
                'update' => 'operator.profile.update',
            ],
            $request->routeIs('technical.*') => [
                'layout' => 'layouts.technical',
                'edit' => 'technical.profile.edit',
                'update' => 'technical.profile.update',
            ],
            $request->routeIs('accountant.*') => [
                'layout' => 'layouts.accountant',
                'edit' => 'accountant.profile.edit',
                'update' => 'accountant.profile.update',
            ],
            default => throw new InvalidArgumentException('Unsupported staff panel for profile.'),
        };
    }
}
