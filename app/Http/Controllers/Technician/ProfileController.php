<?php

declare(strict_types=1);

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Http\Requests\Technician\UpdateProfileRequest;
use App\Models\Technician;
use App\Models\User;
use App\Support\LoginAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $technician = $this->technician($request);
        $technician->load(['branch', 'skills', 'user']);

        return view('technician.profile.edit', [
            'title' => 'پروفایل من',
            'technician' => $technician,
            'user' => $technician->user,
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        LoginAccount $loginAccount,
    ): RedirectResponse {
        $technician = $this->technician($request);
        $user = $technician->user;

        if (! $user instanceof User) {
            abort(404);
        }

        $payload = $request->profilePayload();

        DB::transaction(function () use ($technician, $user, $payload, $loginAccount): void {
            $loginAccount->update(
                $user,
                $payload['name'],
                $payload['username'],
                $payload['password'],
                null,
                $payload['first_name'],
                $payload['last_name'],
                $payload['mobile'],
            );

            $technician->fill([
                'name' => $payload['name'],
            ]);
            $technician->save();
        });

        return redirect()
            ->route('technician.profile.edit')
            ->with('status', 'پروفایل ذخیره شد.');
    }

    private function technician(Request $request): Technician
    {
        $user = $request->user('web');
        $technician = Technician::forUser($user instanceof User ? $user : null);

        if (! $technician instanceof Technician) {
            abort(404);
        }

        return $technician;
    }
}
