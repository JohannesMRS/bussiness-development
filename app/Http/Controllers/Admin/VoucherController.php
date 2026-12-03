<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoucherRequest;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Vouchers are never deleted once created, so past checkouts keep their link; deactivate them instead.
 */
class VoucherController extends Controller
{
    public function index(): View
    {
        return view('admin.vouchers.index', [
            'vouchers' => Voucher::withCount('activeUses')->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.vouchers.form', ['voucher' => null]);
    }

    public function store(VoucherRequest $request): RedirectResponse
    {
        Voucher::create($request->voucherAttributes());

        return redirect()->route('admin.vouchers.index')->with('status', 'Voucher dibuat.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('admin.vouchers.form', ['voucher' => $voucher]);
    }

    public function update(VoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($request->voucherAttributes());

        return redirect()->route('admin.vouchers.index')->with('status', 'Voucher diperbarui. Checkout yang sudah dibuat tidak berubah.');
    }
}
