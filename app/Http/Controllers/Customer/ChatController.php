<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customer side of the customer ↔ store chat. The store side lives in the seller panel (Filament\Seller\Pages\Messages). */
class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $conversations = Conversation::query()
            ->where('customer_id', $request->user()->id)
            ->whereNotNull('last_message_at')
            ->with(['seller', 'latestMessage'])
            ->latest('last_message_at')
            ->get();

        return view('customer.messages.index', ['conversations' => $conversations, 'me' => $request->user()]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        abort_unless($conversation->customer_id === $request->user()->id, 404);

        return view('customer.messages.show', ['conversation' => $conversation->load(['seller', 'product'])]);
    }

    /** Open (or reuse) the conversation with an approved, active store. Optionally remembers which product it is about. */
    public function start(Request $request, int $seller): RedirectResponse
    {
        $customer = $request->user();
        $store = User::query()->approvedSellers()->active()->whereKey($seller)->first();
        abort_if($store === null || $store->id === $customer->id, 404);

        $productId = Product::query()->whereKey($request->integer('product_id'))->where('user_id', $store->id)->value('id');

        $conversation = Conversation::firstOrCreate(['customer_id' => $customer->id, 'seller_id' => $store->id]);
        if ($productId) {
            $conversation->update(['product_id' => $productId]);
        }

        return redirect()->route('account.messages.show', $conversation);
    }
}
