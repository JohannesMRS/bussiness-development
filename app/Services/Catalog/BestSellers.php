<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Services\Report\SalesReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Public products ranked by quantity sold (paid and later, never cancelled or unpaid), topped up with the newest
 * products so the home grid is never half empty on a young store.
 */
class BestSellers
{
    /**
     * @return Collection<int, Product>
     */
    public function get(int $limit = 8): Collection
    {
        $soldItems = fn (Builder $items) => $items->whereHas('order', fn (Builder $orders) => $orders->whereIn('status', SalesReport::SOLD));

        $sold = Product::publiclyVisible()
            ->withCardData()
            ->whereHas('orderItems', $soldItems)
            ->withSum(['orderItems as sold_quantity' => $soldItems], 'quantity')
            ->orderByDesc('sold_quantity')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($sold->count() >= $limit) {
            return $sold;
        }

        $newest = Product::publiclyVisible()
            ->withCardData()
            ->whereKeyNot($sold->modelKeys())
            ->latest()
            ->orderByDesc('id')
            ->limit($limit - $sold->count())
            ->get();

        return $sold->concat($newest)->values();
    }
}
