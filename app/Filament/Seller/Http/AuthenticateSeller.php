<?php

namespace App\Filament\Seller\Http;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Seller panel auth: a seller who has not finished onboarding goes to the next step (verify email / status page) instead of a bare 403. */
class AuthenticateSeller extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        // A customer who applied for a store follows the review in "Toko saya" until the admin approves it.
        if ($user instanceof User && $user->role === User::ROLE_CUSTOMER && $user->hasStoreApplication() && ! $user->isApprovedSeller()) {
            throw new HttpResponseException(redirect()->route('account.store'));
        }

        if ($user instanceof User && $user->role === User::ROLE_SELLER) {
            if (! $user->hasVerifiedEmail()) {
                throw new HttpResponseException(redirect()->route('verification.notice'));
            }
            if (! $user->isApprovedSeller()) {
                throw new HttpResponseException(redirect()->route('seller.pending'));
            }
        }

        parent::authenticate($request, $guards);
    }
}
