<?php

namespace App\Models;

use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    public const PLACEHOLDER_PATH = 'images/products/placeholder.svg';

    protected $fillable = [
        'path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => self::urlFor($this->path));
    }

    /**
     * Public URL for a stored image path, falling back to the placeholder when the file is missing.
     */
    public static function urlFor(?string $path): string
    {
        $exists = $path !== null && Storage::disk('public')->exists($path);

        return url('/storage/'.($exists ? $path : self::PLACEHOLDER_PATH));
    }
}
