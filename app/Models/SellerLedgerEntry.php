<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Database\Factories\SellerLedgerEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only record of a seller's money: credits when orders complete, debits when payouts are transferred.
 * Rows are only written by App\Services\Payout\SellerLedger, never mass-assigned.
 */
class SellerLedgerEntry extends Model
{
    /** @use HasFactory<SellerLedgerEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => LedgerEntryType::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}
