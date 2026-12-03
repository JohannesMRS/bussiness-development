<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BalanceController extends Controller
{
    public function index(Request $request, SellerLedger $ledger): View
    {
        $seller = $request->user();

        return view('seller.balance.index', [
            'balance' => $ledger->balance($seller),
            'available' => $ledger->available($seller),
            'entries' => $seller->ledgerEntries()->latest('id')->paginate(20, pageName: 'mutasi'),
            'payouts' => $seller->payouts()->latest('id')->limit(20)->get(),
            'lastPayout' => $seller->payouts()->latest('id')->first(),
            'minimum' => (int) config('marketplace.min_payout'),
        ]);
    }

    public function requestPayout(Request $request, PayoutService $payouts): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'regex:/^[0-9 -]{5,50}$/'],
        ]);
        $validated['amount'] = (int) $validated['amount'];

        $payouts->request($request->user(), $validated);

        return redirect()->route('seller.balance.index')->with('status', 'Pengajuan pencairan dikirim ke admin.');
    }

    public function proof(Request $request, int $payout): StreamedResponse
    {
        $model = $request->user()->payouts()->whereKey($payout)->whereNotNull('proof_path')->firstOrFail();

        return $this->download($model);
    }

    private function download(Payout $payout): StreamedResponse
    {
        return Storage::disk(PayoutService::PROOF_DISK)
            ->download($payout->proof_path, 'bukti-pencairan-'.$payout->id.'.'.pathinfo($payout->proof_path, PATHINFO_EXTENSION));
    }
}
