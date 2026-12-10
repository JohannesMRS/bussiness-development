<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Services\Payout\PayoutService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Download of a payout's transfer proof (a private file, so it cannot be a plain Filament link). */
class PayoutProofController extends Controller
{
    public function __invoke(Payout $payout): StreamedResponse
    {
        abort_if($payout->proof_path === null, 404);

        return Storage::disk(PayoutService::PROOF_DISK)
            ->download($payout->proof_path, 'bukti-pencairan-'.$payout->id.'.'.pathinfo($payout->proof_path, PATHINFO_EXTENSION));
    }
}
