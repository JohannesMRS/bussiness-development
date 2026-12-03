<?php

namespace App\Http\Controllers\Seller;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Incoming orders for the signed-in seller. Unpaid and expired orders are not shown: there is nothing to do yet.
 */
class OrderController extends Controller
{
    private const VISIBLE = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed, OrderStatus::Cancelled];

    public function __construct(private OrderStatusService $statuses) {}

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom(is_string($request->query('status')) ? $request->query('status') : '');
        $status = in_array($status, self::VISIBLE, true) ? $status : null;

        return view('seller.orders.index', [
            'orders' => $request->user()->sellerOrders()
                ->whereIn('status', $status ? [$status] : self::VISIBLE)
                ->with('items')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'statuses' => self::VISIBLE,
        ]);
    }

    public function show(Request $request, string $code): View
    {
        return view('seller.orders.show', ['order' => $this->find($request, $code)->load('items', 'checkout')]);
    }

    public function process(Request $request, string $code): RedirectResponse
    {
        $order = $this->statuses->transition($this->find($request, $code), OrderStatus::Processing, $request->user());

        return redirect()->route('seller.orders.show', $order->code)->with('status', 'Pesanan diproses.');
    }

    public function ship(Request $request, string $code): RedirectResponse
    {
        $validated = $request->validate(['tracking_number' => ['required', 'string', 'max:100']]);

        $order = $this->statuses->transition($this->find($request, $code), OrderStatus::Shipped, $request->user(), $validated);

        return redirect()->route('seller.orders.show', $order->code)->with('status', 'Pesanan ditandai dikirim.');
    }

    private function find(Request $request, string $code): Order
    {
        return $request->user()->sellerOrders()
            ->where('code', $code)
            ->whereIn('status', self::VISIBLE)
            ->firstOrFail();
    }
}
