<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, int $orderItem): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:'.Review::MAX_BODY],
        ]);

        // Only lines of the customer's own completed orders can be reviewed.
        $item = OrderItem::whereKey($orderItem)
            ->whereHas('order', fn ($query) => $query
                ->where('status', OrderStatus::Completed)
                ->whereHas('checkout', fn ($checkout) => $checkout->where('user_id', $request->user()->id)))
            ->with('order.checkout')
            ->firstOrFail();

        if ($item->review()->exists()) {
            return back()->withErrors(['review' => 'Produk ini sudah Anda ulas.']);
        }

        $review = new Review($validated);
        $review->order_item_id = $item->id;
        $review->user_id = $request->user()->id;
        $review->product_id = $item->product_id;
        $review->save();

        return redirect()->route('account.orders.show', $item->order->checkout->code)->with('status', 'Terima kasih atas ulasan Anda.');
    }

    public function update(Request $request, int $orderItem): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:'.Review::MAX_BODY],
        ]);

        $review = Review::where('order_item_id', $orderItem)->where('user_id', $request->user()->id)
            ->with('orderItem.order.checkout')
            ->firstOrFail();

        // A review hidden by an admin stays as moderated: editing must not be a way around that.
        if ($review->hidden_at !== null) {
            return back()->withErrors(['review' => 'Ulasan ini sedang disembunyikan admin dan tidak dapat diubah.']);
        }

        $review->update($validated);

        return redirect()->route('account.orders.show', $review->orderItem->order->checkout->code)->with('status', 'Ulasan Anda diperbarui.');
    }
}
