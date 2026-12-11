<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Where a seller applicant waits (or reads why the application was rejected). */
class ApplicationStatusController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === User::ROLE_CUSTOMER && $user->hasStoreApplication()) {
            return redirect()->route('account.store');
        }

        abort_unless($user->role === User::ROLE_SELLER, 403);

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($user->isApprovedSeller()) {
            return redirect()->route('filament.seller.pages.dashboard');
        }

        return view('seller.application-status', ['seller' => $user]);
    }
}
