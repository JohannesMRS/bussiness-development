<?php

namespace App\Models;

use App\Enums\Gender;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const MAX_IMAGES = 6;

    /**
     * Fields whose change sends an approved product back to admin review. Price, stock and variants are excluded on purpose.
     *
     * @var list<string>
     */
    public const REVIEWED_FIELDS = [
        'category_id',
        'brand_id',
        'gender',
        'title',
        'short_description',
        'full_description',
        'material',
    ];

    protected $fillable = [
        'category_id',
        'brand_id',
        'gender',
        'title',
        'short_description',
        'full_description',
        'material',
        'price',
        'compare_at_price',
        'weight_grams',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'weight_grams' => 'integer',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function sizeChart(): HasOne
    {
        return $this->hasOne(SizeChart::class);
    }

    /**
     * The product's own size chart, or its category's when it has none.
     */
    public function resolvedSizeChart(): ?SizeChart
    {
        return $this->sizeChart ?? $this->category?->sizeChart;
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->approved()->whereHas('seller', function (Builder $sellerQuery): void {
            $sellerQuery
                ->where('role', User::ROLE_SELLER)
                ->where('is_active', true);
        });
    }

    /**
     * Products with at least one active variant in stock, optionally narrowed to a size and/or colour.
     */
    /**
     * Everything a product card renders, in a fixed number of queries: relations, active variants (stock, swatches)
     * and the visible-review rating as `rating_avg` / `rating_count`.
     */
    public function scopeWithCardData(Builder $query): Builder
    {
        return $query
            ->with(['seller', 'category', 'brand', 'images', 'activeVariants'])
            ->withAvg(['reviews as rating_avg' => fn (Builder $reviews) => $reviews->visible()], 'rating')
            ->withCount(['reviews as rating_count' => fn (Builder $reviews) => $reviews->visible()]);
    }

    /**
     * Products with at least one active, in-stock variant matching the size and colour together.
     * Size and colour each accept one value or a list (any of them matches).
     *
     * @param  string|list<string>|null  $size
     * @param  string|list<string>|null  $color
     */
    public function scopeInStock(Builder $query, string|array|null $size = null, string|array|null $color = null): Builder
    {
        return $query->whereHas('variants', function (Builder $variantQuery) use ($size, $color): void {
            $variantQuery
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->when($size !== null, fn (Builder $q) => $q->whereIn('size', (array) $size))
                ->when($color !== null, fn (Builder $q) => $q->whereIn('color', (array) $color));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function makeUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'product';
        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function effectivePrice(?ProductVariant $variant = null): int
    {
        return $variant?->price_override ?? $this->price;
    }

    public function isOnSale(): bool
    {
        return $this->compare_at_price !== null && $this->compare_at_price > $this->price;
    }

    /**
     * Whole-percent discount against the compare-at price, rounded down so it never overstates the saving.
     */
    public function discountPercent(): ?int
    {
        return $this->isOnSale() ? intdiv(($this->compare_at_price - $this->price) * 100, $this->compare_at_price) : null;
    }

    /**
     * Distinct colours of the active variants, in order of appearance.
     *
     * @return Collection<int, array{label: string, hex: string|null}>
     */
    public function cardSwatches(): Collection
    {
        return $this->activeVariants
            ->unique(fn (ProductVariant $variant): string => mb_strtolower($variant->color))
            ->map(fn (ProductVariant $variant): array => ['label' => $variant->color, 'hex' => $variant->color_hex])
            ->values();
    }

    /**
     * The one badge a card shows: sold out, then sale, then new (created in the last 14 days).
     */
    public function cardBadge(): ?string
    {
        return match (true) {
            $this->totalStock() === 0 => 'soldout',
            $this->isOnSale() => 'sale',
            $this->created_at !== null && $this->created_at->gte(now()->subDays(14)) => 'new',
            default => null,
        };
    }

    public function totalStock(): int
    {
        return (int) $this->activeVariants->sum('stock');
    }

    /**
     * Public URL of the first gallery image, or the placeholder. Eager load `images` when listing products.
     */
    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(fn (): string => ProductImage::urlFor($this->images->first()?->path));
    }

    /** Link WhatsApp untuk bertanya ke seller (bukan untuk memesan). */
    public function getWhatsappUrlAttribute(): ?string
    {
        $seller = $this->seller;
        $number = User::normalizeWhatsappNumber($seller?->whatsapp_number);

        if ($seller === null || $number === null || $number === '') {
            return null;
        }

        $text = sprintf(
            'Halo %s, saya ingin bertanya tentang produk %s.',
            $seller->bussiness_name ?? $seller->name,
            $this->title
        );

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}
