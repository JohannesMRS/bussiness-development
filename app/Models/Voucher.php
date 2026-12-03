<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\VoucherType;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Platform-funded discount on the product subtotal (never on shipping). Usage is counted from checkouts that are
 * still pending or paid, so an expired or cancelled checkout gives its use back automatically.
 */
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'description', 'type', 'value', 'max_discount', 'min_spend',
        'quota', 'per_customer_limit', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => VoucherType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_spend' => 'integer',
            'quota' => 'integer',
            'per_customer_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public static function normalizeCode(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    public function checkouts(): HasMany
    {
        return $this->hasMany(Checkout::class);
    }

    /** Checkouts currently holding a use of this voucher. */
    public function activeUses(): HasMany
    {
        return $this->checkouts()->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::Paid]);
    }

    public function discountFor(int $itemsTotal): int
    {
        $discount = $this->type === VoucherType::Percent
            ? intdiv($itemsTotal * $this->value, 100)
            : $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $itemsTotal));
    }
}
