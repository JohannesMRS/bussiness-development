<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Services\Payout\PayoutService;
use App\Services\Payout\SellerLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
        $seller = $request->user();
        $hasAccount = $seller->hasPayoutAccount();

        // With a saved account the posted account fields are not used at all (edit it in the profile);
        // without one they are required, and the first account typed here becomes the saved default.
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'bank_name' => [Rule::requiredIf(! $hasAccount), 'nullable', 'string', 'max:100'],
            'account_name' => [Rule::requiredIf(! $hasAccount), 'nullable', 'string', 'max:150'],
            'account_number' => [Rule::requiredIf(! $hasAccount), 'nullable', 'string', 'regex:/^[0-9 -]{5,50}$/'],
        ]);

        $data = ['amount' => (int) $validated['amount']];

        if ($hasAccount) {
            $data += ['bank_name' => $seller->payout_bank_name, 'account_name' => $seller->payout_account_name, 'account_number' => $seller->payout_account_number];
        } else {
            $data += ['bank_name' => $validated['bank_name'], 'account_name' => $validated['account_name'], 'account_number' => $validated['account_number']];
        }

        $payouts->request($seller, $data);

        if (! $hasAccount) {
            $seller->forceFill([
                'payout_bank_name' => $data['bank_name'],
                'payout_account_name' => $data['account_name'],
                'payout_account_number' => $data['account_number'],
            ])->save();
        }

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
