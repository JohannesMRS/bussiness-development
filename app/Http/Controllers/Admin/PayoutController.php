<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function __construct(private PayoutService $payouts) {}

    public function index(Request $request): View
    {
        $status = PayoutStatus::tryFrom(is_string($request->query('status')) ? $request->query('status') : '') ?? PayoutStatus::Requested;

        return view('admin.payouts.index', [
            'payouts' => Payout::with('seller')->where('status', $status)->oldest('id')->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Payout $payout, SellerLedger $ledger): View
    {
        $payout->load('seller', 'processedBy');

        return view('admin.payouts.show', [
            'payout' => $payout,
            'balance' => $ledger->balance($payout->seller),
            'entries' => $payout->seller->ledgerEntries()->latest('id')->limit(10)->get(),
        ]);
    }

    public function pay(Request $request, Payout $payout): RedirectResponse
    {
        $validated = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->payouts->markPaid($payout, $request->user(), $validated['proof'], $validated['note'] ?? null);

        return redirect()->route('admin.payouts.show', $payout)->with('status', 'Pencairan ditandai sudah ditransfer.');
    }

    public function reject(Request $request, Payout $payout): RedirectResponse
    {
        $validated = $request->validate(['note' => ['required', 'string', 'max:500']]);

        $this->payouts->reject($payout, $request->user(), $validated['note']);

        return redirect()->route('admin.payouts.show', $payout)->with('status', 'Pencairan ditolak.');
    }

    public function proof(Payout $payout): StreamedResponse
    {
        abort_if($payout->proof_path === null, 404);

        return Storage::disk(PayoutService::PROOF_DISK)
            ->download($payout->proof_path, 'bukti-pencairan-'.$payout->id.'.'.pathinfo($payout->proof_path, PATHINFO_EXTENSION));
    }
}
