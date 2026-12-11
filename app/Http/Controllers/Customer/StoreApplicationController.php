<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Toko saya" in the customer account: apply to open a store, follow the review, then reach the seller panel. */
class StoreApplicationController extends Controller
{
    public function show(Request $request): View
    {
        return view('customer.store.show', ['user' => $request->user()]);
    }

    public function apply(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->canApplyForStore(), 403);

        $number = $request->input('whatsapp_number');
        if (is_string($number)) {
            $request->merge(['whatsapp_number' => User::normalizeWhatsappNumber($number)]);
        }

        $validated = $request->validate([
            'bussiness_name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'regex:/^628[0-9]{7,11}$/'],
            'bussiness_description' => ['required', 'string', 'max:5000'],
        ]);

        // The role stays "customer": the same account keeps shopping while the store waits for the admin.
        $user->forceFill([
            ...$validated,
            'seller_status' => User::SELLER_PENDING,
            'seller_reviewed_at' => null,
            'seller_rejection_reason' => null,
        ])->save();

        return redirect()->route('account.store')->with('status', __('shop.store_apply.sent'));
    }
}
