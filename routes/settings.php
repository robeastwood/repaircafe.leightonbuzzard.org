<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\VolunteeringController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->middleware('throttle:email-changes')->name('profile.update');
    Route::put('settings/emails', [ProfileController::class, 'updateEmailChoices'])->name('email-choices.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/volunteering', [VolunteeringController::class, 'edit'])->name('volunteering.edit');
    Route::put('settings/volunteering/skills', [VolunteeringController::class, 'updateSkills'])->name('volunteering.skills');
    Route::post('settings/volunteering/applications', [VolunteeringController::class, 'apply'])->middleware('throttle:10,60')->name('volunteering.apply');
    Route::delete('settings/volunteering/applications/{role}', [VolunteeringController::class, 'withdraw'])->name('volunteering.withdraw');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
