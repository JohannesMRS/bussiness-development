<?php

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Shipping\ShippingRate;
use App\Services\Shipping\ShippingRateProvider;
use App\Services\Shipping\ShippingUnavailableException;
use App\Services\Voucher\VoucherService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns a customer's cart into one checkout (one payment) split into one order per seller.
 *
 * @phpstan-type Shipment array{seller: User, items: Collection<int, CartItem>, subtotal: int, weight: int, rates: list<ShippingRate>, error: string|null}
 */
class CheckoutService
{
    public function __construct(
        private CartService $carts,
        private ShippingRateProvider $shipping,
        private VoucherService $vouchers,
    ) {}

    /**
     * Group the cart by seller and fetch shipping options for each group, without writing anything.
     *
     * @return array{shipments: Collection<int, Shipment>, notices: list<string>}
     */
    public function quote(User $customer, Address $address): array
    {
        $cart = $this->carts->current($customer);

        if ($cart === null) {
            return ['shipments' => collect(), 'notices' => []];
        }

        ['items' => $items, 'notices' => $notices] = $this->carts->refresh($cart);

        return ['shipments' => $this->shipments($items, $address), 'notices' => $notices];
    }

    /**
     * @param  array<int|string, string>  $shippingChoices  rate key (see ShippingRate::key()) per seller id
     *
     * @throws ValidationException when the cart changed, stock ran out, a shipping choice is missing or unknown,
     *                             or the voucher cannot be used
     */
    public function place(User $customer, Address $address, array $shippingChoices, ?string $voucherCode = null): Checkout
    {
        $cart = $this->carts->current($customer);
        ['items' => $items, 'notices' => $notices] = $cart === null
            ? ['items' => collect(), 'notices' => []]
            : $this->carts->refresh($cart);

        if ($notices !== []) {
            throw ValidationException::withMessages(['cart' => $notices]);
        }

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Keranjang Anda kosong.']);
        }

        // Shipping is priced before the transaction so no row locks are held during the HTTP call.
        $shipments = $this->shipments($items, $address);
        $chosenRates = $this->chosenRates($shipments, $shippingChoices);

        return DB::transaction(function () use ($customer, $address, $cart, $shipments, $chosenRates, $voucherCode): Checkout {
            $variants = ProductVariant::query()
                ->whereKey($shipments->flatMap(fn (array $shipment) => $shipment['items']->pluck('product_variant_id'))->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $products = Product::publiclyVisible()->whereKey($variants->pluck('product_id')->unique()->all())->get()->keyBy('id');

            $this->ensureStillAvailable($shipments, $variants, $products);

            $commissionBp = Setting::commissionBp();
            $orderRows = $shipments->map(function (array $shipment) use ($variants, $products, $chosenRates, $commissionBp): array {
                $lines = $shipment['items']->map(function (CartItem $item) use ($variants, $products): array {
                    $variant = $variants[$item->product_variant_id];
                    $unitPrice = $products[$variant->product_id]->effectivePrice($variant);

                    return ['item' => $item, 'variant' => $variant, 'product' => $products[$variant->product_id], 'unit_price' => $unitPrice, 'line_total' => $unitPrice * $item->quantity];
                });
                $subtotal = (int) $lines->sum('line_total');
                $rate = $chosenRates[$shipment['seller']->id];
                $commission = Order::commissionFor($subtotal, $commissionBp);

                return [
                    'shipment' => $shipment,
                    'lines' => $lines,
                    'rate' => $rate,
                    'subtotal' => $subtotal,
                    'commission' => $commission,
                    'seller_net' => $subtotal + $rate->cost - $commission,
                ];
            });

            $itemsTotal = (int) $orderRows->sum('subtotal');
            $shippingTotal = (int) $orderRows->sum(fn (array $row): int => $row['rate']->cost);

            // The voucher row is locked so its quota cannot be taken twice; the platform pays the discount,
            // so seller_net and commission stay based on the full subtotal.
            ['voucher' => $voucher, 'discount' => $discount] = filled($voucherCode)
                ? $this->vouchers->apply($voucherCode, $customer, $itemsTotal, lock: true)
                : ['voucher' => null, 'discount' => 0];
            $orderDiscounts = $this->vouchers->allocate($discount, $orderRows->values()->map(fn (array $row): int => $row['subtotal']));

            $checkout = new Checkout;
            $checkout->user_id = $customer->id;
            $checkout->code = $this->uniqueCheckoutCode();
            $checkout->shipping_address = $address->toSnapshot();
            $checkout->items_total = $itemsTotal;
            $checkout->shipping_total = $shippingTotal;
            $checkout->discount_total = $discount;
            $checkout->voucher_id = $voucher?->id;
            $checkout->voucher_code = $voucher?->code;
            $checkout->grand_total = $itemsTotal + $shippingTotal - $discount;
            $checkout->payment_status = PaymentStatus::Pending;
            $checkout->expires_at = now()->addHours((int) config('marketplace.payment_window_hours'));
            $checkout->save();

            foreach ($orderRows->values() as $index => $row) {
                $order = new Order;
                $order->checkout_id = $checkout->id;
                $order->seller_id = $row['shipment']['seller']->id;
                $order->code = $checkout->code.'-'.($index + 1);
                $order->subtotal = $row['subtotal'];
                $order->shipping_cost = $row['rate']->cost;
                $order->discount = $orderDiscounts[$index];
                $order->commission_bp = $commissionBp;
                $order->commission_amount = $row['commission'];
                $order->seller_net = $row['seller_net'];
                $order->status = OrderStatus::PendingPayment;
                $order->courier_code = $row['rate']->courierCode;
                $order->courier_name = $row['rate']->courierName;
                $order->courier_service = $row['rate']->service;
                $order->shipping_etd = $row['rate']->etd;
                $order->weight_grams = $row['shipment']['weight'];
                $order->save();

                foreach ($row['lines'] as $line) {
                    $orderItem = new OrderItem;
                    $orderItem->order_id = $order->id;
                    $orderItem->product_id = $line['product']->id;
                    $orderItem->product_variant_id = $line['variant']->id;
                    $orderItem->product_title = $line['product']->title;
                    $orderItem->sku = $line['variant']->sku;
                    $orderItem->size = $line['variant']->size;
                    $orderItem->color = $line['variant']->color;
                    $orderItem->unit_price = $line['unit_price'];
                    $orderItem->quantity = $line['item']->quantity;
                    $orderItem->line_total = $line['line_total'];
                    $orderItem->save();

                    $line['variant']->decrement('stock', $line['item']->quantity);
                }
            }

            $cart->items()->delete();

            return $checkout->load('orders.items');
        });
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @return Collection<int, Shipment>
     */
    private function shipments(Collection $items, Address $address): Collection
    {
        return $items
            ->groupBy(fn (CartItem $item): int => $item->variant->product->user_id)
            ->map(function (Collection $sellerItems) use ($address): array {
                $seller = $sellerItems->first()->variant->product->seller;
                $weight = (int) $sellerItems->sum(fn (CartItem $item): int => $item->variant->product->weight_grams * $item->quantity);
                $shipment = [
                    'seller' => $seller,
                    'items' => $sellerItems->values(),
                    'subtotal' => (int) $sellerItems->sum(fn (CartItem $item): int => $item->lineTotal()),
                    'weight' => $weight,
                    'rates' => [],
                    'error' => null,
                ];

                if (! $seller->hasShippingOrigin()) {
                    $shipment['error'] = sprintf('Toko %s belum mengatur alamat pengiriman, jadi produknya belum bisa di-checkout.', $seller->bussiness_name ?? $seller->name);

                    return $shipment;
                }

                try {
                    $shipment['rates'] = $this->shipping->rates($seller->origin_destination_id, $address->destination_id, max(1, $weight));
                } catch (ShippingUnavailableException) {
                    $shipment['error'] = 'Ongkir tidak dapat dihitung saat ini. Coba lagi beberapa saat lagi.';

                    return $shipment;
                }

                if ($shipment['rates'] === []) {
                    $shipment['error'] = 'Tidak ada kurir yang melayani rute ini.';
                }

                return $shipment;
            })
            ->values();
    }

    /**
     * @param  Collection<int, Shipment>  $shipments
     * @param  array<int|string, string>  $choices
     * @return array<int, ShippingRate>
     */
    private function chosenRates(Collection $shipments, array $choices): array
    {
        $chosen = [];
        $errors = [];

        foreach ($shipments as $shipment) {
            $sellerId = $shipment['seller']->id;

            if ($shipment['error'] !== null) {
                $errors["shipping.$sellerId"] = $shipment['error'];

                continue;
            }

            $rate = collect($shipment['rates'])->first(fn (ShippingRate $rate): bool => $rate->key() === ($choices[$sellerId] ?? null));

            if ($rate === null) {
                $errors["shipping.$sellerId"] = 'Pilih kurir untuk pesanan dari '.($shipment['seller']->bussiness_name ?? $shipment['seller']->name).'.';

                continue;
            }

            $chosen[$sellerId] = $rate;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $chosen;
    }

    /**
     * Re-check against locked rows: someone else may have bought the last pair, or the product may have been unpublished.
     *
     * @param  Collection<int, Shipment>  $shipments
     * @param  \Illuminate\Database\Eloquent\Collection<int, ProductVariant>  $variants
     * @param  \Illuminate\Database\Eloquent\Collection<int, Product>  $products
     */
    private function ensureStillAvailable(Collection $shipments, $variants, $products): void
    {
        $problems = [];

        foreach ($shipments->flatMap(fn (array $shipment) => $shipment['items']) as $item) {
            $variant = $variants->get($item->product_variant_id);
            $label = sprintf('%s (%s, %s)', $item->variant->product->title, $item->variant->size, $item->variant->color);

            if ($variant === null || ! $variant->is_active || ! $products->has($variant->product_id)) {
                $problems[] = "$label sudah tidak tersedia.";
            } elseif ($variant->stock < $item->quantity) {
                $problems[] = "Stok $label tinggal {$variant->stock}.";
            }
        }

        if ($problems !== []) {
            throw ValidationException::withMessages(['cart' => $problems]);
        }
    }

    private function uniqueCheckoutCode(): string
    {
        do {
            $code = 'CO'.now()->format('ymd').Str::upper(Str::random(6));
        } while (Checkout::where('code', $code)->exists());

        return $code;
    }
}
