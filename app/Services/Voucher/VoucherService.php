<?php

namespace App\Services\Voucher;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /**
     * Find a usable voucher and its discount for this customer and product subtotal.
     * Pass $lock inside the checkout transaction so two customers cannot take the last use at once.
     *
     * @return array{voucher: Voucher, discount: int}
     *
     * @throws ValidationException with a message for the customer
     */
    public function apply(string $code, User $customer, int $itemsTotal, bool $lock = false): array
    {
        $query = Voucher::where('code', Voucher::normalizeCode($code));
        $voucher = ($lock ? $query->lockForUpdate() : $query)->first();

        $fail = fn (string $message) => throw ValidationException::withMessages(['voucher_code' => $message]);

        if ($voucher === null || ! $voucher->is_active) {
            $fail('Kode voucher tidak valid.');
        }

        if ($voucher->starts_at?->isFuture()) {
            $fail('Voucher ini belum berlaku.');
        }

        if ($voucher->ends_at?->isPast()) {
            $fail('Voucher ini sudah berakhir.');
        }

        if ($itemsTotal < $voucher->min_spend) {
            $fail('Voucher ini butuh minimal belanja Rp '.number_format($voucher->min_spend, 0, ',', '.').' (tanpa ongkir).');
        }

        if ($voucher->quota !== null && $voucher->activeUses()->count() >= $voucher->quota) {
            $fail('Kuota voucher ini sudah habis.');
        }

        if ($voucher->activeUses()->where('user_id', $customer->id)->count() >= $voucher->per_customer_limit) {
            $fail('Anda sudah memakai voucher ini.');
        }

        return ['voucher' => $voucher, 'discount' => $voucher->discountFor($itemsTotal)];
    }

    /**
     * Split a checkout discount over its orders in proportion to their subtotals; the rounding remainder goes to
     * the last order so the parts always add up to the total.
     *
     * @param  Collection<int, int>  $subtotals  keyed like the orders
     * @return Collection<int, int>
     */
    public function allocate(int $discount, Collection $subtotals): Collection
    {
        $itemsTotal = (int) $subtotals->sum();

        if ($discount === 0 || $itemsTotal === 0) {
            return $subtotals->map(fn (): int => 0);
        }

        $shares = $subtotals->map(fn (int $subtotal): int => intdiv($discount * $subtotal, $itemsTotal));
        $lastKey = $subtotals->keys()->last();
        $shares[$lastKey] += $discount - (int) $shares->sum();

        return $shares;
    }
}
