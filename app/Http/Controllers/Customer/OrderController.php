<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Services\Order\OrderStatusService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\PaymentUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A customer's purchases, listed per checkout (one payment) with the per-seller orders inside.
 */
class OrderController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        return view('customer.orders.index', [
            'checkouts' => $request->user()->checkouts()
                ->with('orders.seller')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function show(Request $request, string $code): View
    {
        $checkout = $this->find($request, $code)->load('orders.items.review', 'orders.seller');

        return view('customer.orders.show', [
            'checkout' => $checkout,
            'paymentAvailable' => $this->payments->isAvailable(),
        ]);
    }

    public function pay(Request $request, string $code): RedirectResponse|JsonResponse
    {
        $checkout = $this->find($request, $code);

        try {
            $redirectUrl = $this->payments->start($checkout);
        } catch (PaymentUnavailableException $exception) {
            $message = 'Pembayaran belum bisa dimulai: '.$exception->getMessage();

            return $request->wantsJson()
                ? throw ValidationException::withMessages(['payment' => $message])
                : $this->backToOrder($checkout)->withErrors(['payment' => $message]);
        }

        // The Snap popup asks for JSON; everyone else (no JS, no client key) is redirected to the hosted payment page.
        return $request->wantsJson()
            ? response()->json([
                'token' => $checkout->payment_token,
                'redirect_url' => $redirectUrl,
                'finish_url' => route('account.orders.payment.finish', $checkout->code),
            ])
            : redirect()->away($redirectUrl);
    }

    /**
     * Midtrans sends the customer back here after the payment page; the status is checked with Midtrans directly.
     */
    public function finish(Request $request, string $code): RedirectResponse
    {
        return $this->refreshStatus($request, $code);
    }

    public function refreshStatus(Request $request, string $code): RedirectResponse
    {
        $checkout = $this->find($request, $code);

        try {
            $checkout = $this->payments->sync($checkout);
        } catch (PaymentUnavailableException|HttpException) {
            return $this->backToOrder($checkout)->withErrors(['payment' => 'Status pembayaran belum bisa dicek. Coba lagi beberapa saat lagi.']);
        }

        return $this->backToOrder($checkout)->with('status', 'Status pembayaran: '.$checkout->payment_status->label().'.');
    }

    public function cancel(Request $request, string $code): RedirectResponse
    {
        $checkout = $this->find($request, $code);

        try {
            $this->payments->cancelByCustomer($checkout);
        } catch (PaymentUnavailableException|HttpException) {
            return $this->backToOrder($checkout)->withErrors(['payment' => 'Pesanan belum bisa dibatalkan karena status pembayaran tidak bisa dipastikan. Coba lagi nanti.']);
        }

        return $this->backToOrder($checkout)->with('status', 'Pesanan dibatalkan.');
    }

    public function complete(Request $request, string $code, string $orderCode, OrderStatusService $statuses): RedirectResponse
    {
        $checkout = $this->find($request, $code);
        $order = $checkout->orders()->where('code', $orderCode)->firstOrFail();

        $statuses->transition($order, OrderStatus::Completed, $request->user());

        return $this->backToOrder($checkout)->with('status', "Pesanan {$order->code} selesai. Terima kasih!");
    }

    private function find(Request $request, string $code): Checkout
    {
        return Checkout::where('code', $code)->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function backToOrder(Checkout $checkout): RedirectResponse
    {
        return redirect()->route('account.orders.show', $checkout->code);
    }
}
