<?php

namespace App\Http\Controllers;

use App\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Midtrans HTTP notification endpoint (excluded from CSRF in bootstrap/app.php).
 * Trust comes only from the signature; any non-2xx answer makes Midtrans retry later.
 */
class PaymentNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $payments->handleNotification($request->json()->all() ?: $request->all());

        return response()->json(['status' => 'ok']);
    }
}
