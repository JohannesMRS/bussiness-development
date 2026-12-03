<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkouts) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $addresses = $user->addresses()->get();

        if ($addresses->isEmpty()) {
            return redirect()->route('account.addresses.create', ['next' => 'checkout'])
                ->with('status', 'Tambahkan alamat pengiriman terlebih dahulu.');
        }

        $selectedId = $request->query('address');
        $address = (is_string($selectedId) && ctype_digit($selectedId) ? $addresses->firstWhere('id', (int) $selectedId) : null)
            ?? $addresses->first();

        $quote = $this->checkouts->quote($user, $address);

        if ($quote['shipments']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Keranjang Anda kosong.');
        }

        return view('customer.checkout.show', [
            'addresses' => $addresses,
            'address' => $address,
            'shipments' => $quote['shipments'],
            'notices' => $quote['notices'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
            'shipping' => ['required', 'array'],
            'shipping.*' => ['required', 'string', 'max:100'],
        ]);

        /** @var Address $address */
        $address = $request->user()->addresses()->findOrFail($validated['address_id']);

        $checkout = $this->checkouts->place($request->user(), $address, $validated['shipping']);

        return redirect()->route('account.orders.show', $checkout)
            ->with('status', 'Pesanan dibuat. Selesaikan pembayaran sebelum '.$checkout->expires_at->timezone(config('app.timezone'))->format('d M Y H:i').'.');
    }
}
