<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "Not your email?" on the verify-email screen: an unverified user fixes a mistyped address and gets a fresh link there. */
class VerificationEmailController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRoute());
        }

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->forceFill(['email' => $validated['email'], 'email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', 'verification-email-changed');
    }
}
