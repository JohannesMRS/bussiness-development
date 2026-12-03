<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\Checkout\CheckoutService;
use App\Services\Voucher\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkouts,
        private VoucherService $vouchers,
    ) {}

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

        // Preview only; the voucher is checked again (with a lock) when the order is placed.
        $voucherCode = is_string($request->query('voucher')) ? trim($request->query('voucher')) : '';
        $voucherPreview = null;
        $voucherError = null;

        if ($voucherCode !== '') {
            try {
                $voucherPreview = $this->vouchers->apply($voucherCode, $user, (int) $quote['shipments']->sum('subtotal'));
            } catch (ValidationException $exception) {
                $voucherError = $exception->validator->errors()->first('voucher_code');
            }
        }

        return view('customer.checkout.show', [
            'addresses' => $addresses,
            'address' => $address,
            'shipments' => $quote['shipments'],
            'notices' => $quote['notices'],
            'voucherCode' => $voucherCode,
            'voucherPreview' => $voucherPreview,
            'voucherError' => $voucherError,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
            'shipping' => ['required', 'array'],
            'shipping.*' => ['required', 'string', 'max:100'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
        ]);

        /** @var Address $address */
        $address = $request->user()->addresses()->findOrFail($validated['address_id']);

        $checkout = $this->checkouts->place($request->user(), $address, $validated['shipping'], $validated['voucher_code'] ?? null);

        return redirect()->route('account.orders.show', $checkout)
            ->with('status', 'Pesanan dibuat. Selesaikan pembayaran sebelum '.$checkout->expires_at->timezone(config('app.timezone'))->format('d M Y H:i').'.');
    }
}
