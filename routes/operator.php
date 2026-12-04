<?php

declare(strict_types=1);

use App\Http\Controllers\Operator\DashboardController;
use App\Http\Controllers\Staff\ProfileController as StaffProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('/profile', [StaffProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [StaffProfileController::class, 'update'])
    ->middleware('throttle:staff-profile')
    ->name('profile.update');

require __DIR__.'/operator-operations.php';
