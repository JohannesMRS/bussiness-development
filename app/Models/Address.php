<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    protected $fillable = [
        'label',
        'recipient_name',
        'phone',
        'destination_id',
        'destination_label',
        'street',
        'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'destination_id' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Copy stored on the checkout so later address edits never change a placed order.
     *
     * @return array<string, mixed>
     */
    public function toSnapshot(): array
    {
        return $this->only(['label', 'recipient_name', 'phone', 'destination_id', 'destination_label', 'street', 'postal_code']);
    }
}
