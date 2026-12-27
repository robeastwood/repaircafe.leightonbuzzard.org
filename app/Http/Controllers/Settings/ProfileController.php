<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Notifications\EmailAddressChanged;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $confirmedAddress = $user->hasVerifiedEmail() ? $user->email : null;

        $user->fill($request->safe(['name', 'email']));
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null, 'invited_at' => null]);
        }

        $user->save();

        if ($emailChanged && $confirmedAddress !== null) {
            Notification::route('mail', $confirmedAddress)->notify(new EmailAddressChanged);
        }

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Turn the emails people can do without on or off.
     */
    public function updateEmailChoices(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'wants_event_reminders' => $request->boolean('wants_event_reminders'),
            'wants_repair_updates' => $request->boolean('wants_repair_updates'),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your choices are saved.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return redirect('/');
    }
}
