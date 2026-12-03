<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected $fillable = [
        'size',
        'color',
        'color_hex',
        'stock',
        'price_override',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'price_override' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isAvailable(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    /**
     * SKU is derived server-side so sellers never have to keep it unique themselves.
     */
    public static function makeSku(int $productId, string $size, string $color): string
    {
        return Str::upper(sprintf('P%d-%s-%s', $productId, Str::slug($size), Str::slug($color)));
    }
}
