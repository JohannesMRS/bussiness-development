<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only audit trail of gateway notifications (I-24). */
class PaymentEventController extends Controller
{
    /** @var array<string, string> */
    public const OUTCOMES = [
        'processed' => 'Diproses',
        'amount_mismatch' => 'Nominal tidak cocok',
        'rejected_signature' => 'Tanda tangan ditolak',
        'unknown_order' => 'Pesanan tak dikenal',
    ];

    public function index(Request $request): View
    {
        $outcome = $request->query('outcome');
        $outcome = is_string($outcome) && array_key_exists($outcome, self::OUTCOMES) ? $outcome : null;

        return view('admin.payment-events.index', [
            'events' => PaymentEvent::query()
                ->when($outcome !== null, fn ($query) => $query->where('outcome', $outcome))
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
            'outcome' => $outcome,
            'outcomes' => self::OUTCOMES,
        ]);
    }
}
