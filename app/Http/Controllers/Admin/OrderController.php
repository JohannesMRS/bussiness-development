<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\Order;
use App\Services\Order\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom(is_string($request->query('status')) ? $request->query('status') : '');

        return view('admin.orders.index', [
            'orders' => Order::with('seller', 'checkout.customer')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            'status' => $status,
            'refundsNeeded' => Checkout::whereNotNull('refund_required_at')->latest('refund_required_at')->get(),
        ]);
    }

    public function show(string $code): View
    {
        return view('admin.orders.show', [
            'order' => Order::where('code', $code)->with('items', 'seller', 'checkout.customer', 'cancelledBy')->firstOrFail(),
        ]);
    }

    public function cancel(Request $request, string $code, OrderStatusService $statuses): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $order = Order::where('code', $code)->firstOrFail();

        $statuses->transition($order, OrderStatus::Cancelled, $request->user(), $validated);

        return redirect()->route('admin.orders.show', $order->code)
            ->with('status', 'Pesanan dibatalkan dan stok dikembalikan. Kembalikan dana Rp '.number_format($order->subtotal + $order->shipping_cost - $order->discount, 0, ',', '.').' ke customer secara manual.');
    }
}
