<?php

namespace App\Services\Report;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Checkout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Payout\SellerLedger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Figures for the admin and seller dashboards. Every number comes from a bounded aggregate query.
 *
 * Definitions:
 * - "sold" orders: paid, processing, shipped or completed (money received, not cancelled).
 * - GMV: grand total of paid checkouts (what customers paid, after vouchers).
 * - Commission earned: commission of completed orders; commission in progress: of sold orders not completed yet.
 */
class SalesReport
{
    /** @var list<OrderStatus> */
    public const SOLD = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];

    public function __construct(private SellerLedger $ledger) {}

    /**
     * @return array<string, mixed>
     */
    public function admin(int $days = 30): array
    {
        $paidCheckouts = Checkout::where('payment_status', PaymentStatus::Paid);
        $sold = Order::whereIn('status', self::SOLD);

        return [
            'gmv' => (int) (clone $paidCheckouts)->sum('grand_total'),
            'paid_checkouts' => (clone $paidCheckouts)->count(),
            'voucher_cost' => (int) (clone $paidCheckouts)->sum('discount_total'),
            'order_counts' => $this->statusCounts(Order::query()),
            'commission_earned' => (int) Order::where('status', OrderStatus::Completed)->sum('commission_amount'),
            'commission_pending' => (int) (clone $sold)->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped])->sum('commission_amount'),
            'payouts_requested' => [
                'count' => Payout::where('status', PayoutStatus::Requested)->count(),
                'amount' => (int) Payout::where('status', PayoutStatus::Requested)->sum('amount'),
            ],
            'refunds_open' => Checkout::whereNotNull('refund_required_at')->whereNull('refund_completed_at')->count(),
            'daily' => $this->daily(Order::query(), $days),
            'top_products' => $this->topProducts(OrderItem::query(), $days),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function seller(User $seller, int $days = 30): array
    {
        $orders = fn (): Builder => Order::where('seller_id', $seller->id);

        return [
            'order_counts' => $this->statusCounts($orders()),
            'to_process' => $orders()->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->count(),
            'earned' => (int) $orders()->where('status', OrderStatus::Completed)->sum('seller_net'),
            'in_progress' => (int) $orders()->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped])->sum('seller_net'),
            'balance' => $this->ledger->balance($seller),
            'available' => $this->ledger->available($seller),
            'low_stock' => ProductVariant::query()
                ->where('is_active', true)
                ->where('stock', '<=', (int) config('marketplace.low_stock_threshold'))
                ->whereHas('product', fn (Builder $query) => $query->where('user_id', $seller->id))
                ->with('product:id,title,slug')
                ->orderBy('stock')
                ->limit(20)
                ->get(),
            'daily' => $this->daily($orders(), $days),
            'top_products' => $this->topProducts(OrderItem::whereHas('order', fn (Builder $query) => $query->where('seller_id', $seller->id)), $days),
        ];
    }

    /**
     * @return array<string, int> count per status value
     */
    private function statusCounts(Builder $orders): array
    {
        return $orders->toBase()
            ->selectRaw('status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * Sold orders per day over the last $days days (by payment date, in the report timezone), zero-filled.
     * One query fetches the window's rows; grouping happens here so the day boundary follows the local timezone.
     *
     * @return Collection<int, array{date: string, orders: int, revenue: int}>
     */
    private function daily(Builder $orders, int $days): Collection
    {
        $timezone = (string) config('marketplace.report_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $from = $today->subDays($days - 1);

        $rows = (clone $orders)
            ->whereIn('status', self::SOLD)
            ->where('paid_at', '>=', $from->utc())
            ->toBase()
            ->get(['paid_at', 'subtotal'])
            ->groupBy(fn (object $row): string => CarbonImmutable::parse($row->paid_at, 'UTC')->setTimezone($timezone)->toDateString());

        return collect(range(0, $days - 1))->map(function (int $offset) use ($from, $rows): array {
            $date = $from->addDays($offset)->toDateString();
            $dayRows = $rows->get($date, collect());

            return ['date' => $date, 'orders' => $dayRows->count(), 'revenue' => (int) $dayRows->sum('subtotal')];
        });
    }

    /**
     * Best sellers by quantity over the last $days days.
     *
     * @return Collection<int, object{product_title: string, quantity: int, revenue: int}>
     */
    private function topProducts(Builder $items, int $days): Collection
    {
        return $items
            ->whereHas('order', fn (Builder $query) => $query
                ->whereIn('status', self::SOLD)
                ->where('paid_at', '>=', now()->subDays($days)))
            ->toBase()
            ->selectRaw('product_title, SUM(quantity) AS quantity, SUM(line_total) AS revenue')
            ->groupBy('product_title')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get()
            ->map(fn (object $row): object => (object) [
                'product_title' => $row->product_title,
                'quantity' => (int) $row->quantity,
                'revenue' => (int) $row->revenue,
            ]);
    }
}
