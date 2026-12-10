<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\Payout\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Transfer proof of one of the seller's own payouts (another seller's payout is a 404). */
class PayoutProofController extends Controller
{
    public function __invoke(Request $request, int $payout): StreamedResponse
    {
        $model = $request->user()->payouts()->whereKey($payout)->whereNotNull('proof_path')->firstOrFail();

        return Storage::disk(PayoutService::PROOF_DISK)
            ->download($model->proof_path, 'bukti-pencairan-'.$model->id.'.'.pathinfo($model->proof_path, PATHINFO_EXTENSION));
    }
}
