<?php

namespace App\Http\Controllers;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\Catalog\BestSellers;
use App\View\Composers\StorefrontComposer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /** @var list<string> */
    private const SORTS = ['newest', 'price_asc', 'price_desc'];

    /** Most values accepted per multi-choice filter (size, colour). */
    private const MAX_CHOICES = 12;

    /** Relations a product card needs. */
    private const CARD_RELATIONS = ['seller', 'category', 'brand', 'images'];

    public function home(BestSellers $bestSellers): View
    {
        $newProducts = Product::publiclyVisible()
            ->withCardData()
            ->latest()
            ->take(8)
            ->get();

        $stats = Product::publiclyVisible()
            ->toBase()
            ->selectRaw('COUNT(*) AS products, COUNT(DISTINCT user_id) AS stores')
            ->selectRaw('MAX(CASE WHEN compare_at_price > price THEN (compare_at_price - price) * 100 / compare_at_price END) AS max_discount')
            ->first();

        return view('public.home', [
            'newProducts' => $newProducts,
            'bestSellers' => $bestSellers->get(8),
            'categoryEntries' => $this->categoryEntries(),
            // Rounded down, and only from public products: the hero never overstates a discount.
            'maxDiscount' => (int) floor((float) ($stats->max_discount ?? 0)),
            'productCount' => (int) $stats->products,
            'storeCount' => (int) $stats->stores,
            'promoVoucher' => Voucher::usableNow(),
        ]);
    }

    /**
     * The two category blocks on the home page, each pictured by its newest public product (or the placeholder).
     *
     * @return array<string, array{label: string, url: string, image: string}> keyed like StorefrontComposer::CATEGORY_SHORTCUTS
     */
    private function categoryEntries(): array
    {
        $categories = Category::whereIn('slug', StorefrontComposer::CATEGORY_SHORTCUTS)->get()->keyBy('slug');
        $entries = [];

        foreach (StorefrontComposer::CATEGORY_SHORTCUTS as $key => $slug) {
            $category = $categories->get($slug);
            $cover = $category === null ? null : Product::publiclyVisible()
                ->where('category_id', $category->id)
                ->with('images')
                ->latest()
                ->first();

            $entries[$key] = [
                'label' => __('public.nav.'.$key),
                'url' => $category === null ? route('catalog.index') : route('catalog.index', ['category' => $slug]),
                'image' => $cover?->cover_image_url ?? ProductImage::urlFor(null),
            ];
        }

        return $entries;
    }

    public function index(Request $request): View
    {
        $filters = $this->catalogFilters($request);

        $products = Product::publiclyVisible()
            ->withCardData()
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';
                $query->where(function (Builder $searchQuery) use ($term): void {
                    $searchQuery
                        ->whereLike('title', $term)
                        ->orWhereHas('brand', fn (Builder $brandQuery) => $brandQuery->whereLike('name', $term))
                        ->orWhereHas('seller', fn (Builder $sellerQuery) => $sellerQuery->whereLike('bussiness_name', $term));
                });
            })
            ->when($filters['category'] !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $q) => $q->where('slug', $filters['category'])))
            ->when($filters['brand'] !== '', fn (Builder $query) => $query->whereHas('brand', fn (Builder $q) => $q->where('slug', $filters['brand'])))
            ->when($filters['gender'] !== null, fn (Builder $query) => $query->whereIn('gender', [$filters['gender']->value, Gender::Unisex->value]))
            ->when($filters['size'] !== [] || $filters['color'] !== [], fn (Builder $query) => $query->inStock(
                $filters['size'] !== [] ? $filters['size'] : null,
                $filters['color'] !== [] ? $filters['color'] : null,
            ))
            ->when($filters['min_price'] !== null, fn (Builder $query) => $query->where('price', '>=', $filters['min_price']))
            ->when($filters['max_price'] !== null, fn (Builder $query) => $query->where('price', '<=', $filters['max_price']))
            ->when($filters['sort'] === 'price_asc', fn (Builder $query) => $query->orderBy('price')->orderByDesc('id'))
            ->when($filters['sort'] === 'price_desc', fn (Builder $query) => $query->orderByDesc('price')->orderByDesc('id'))
            ->when($filters['sort'] === 'newest', fn (Builder $query) => $query->latest()->orderByDesc('id'))
            ->paginate(12)
            ->withQueryString();

        return view('public.catalog.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'genders' => Gender::cases(),
            'sizes' => ProductVariant::query()->where('is_active', true)->where('stock', '>', 0)->distinct()->orderBy('size')->pluck('size'),
            // One row per colour name with a representative hex for the swatch.
            'colors' => ProductVariant::query()->where('is_active', true)->where('stock', '>', 0)
                ->groupBy('color')->orderBy('color')->selectRaw('color, MAX(color_hex) AS color_hex')->toBase()->get(),
            'search' => $filters['q'],
            'categorySlug' => $filters['category'],
        ]);
    }

    /**
     * Public query-string filters, normalised so that unknown or malformed values are simply ignored.
     *
     * @return array{q: string, category: string, brand: string, gender: Gender|null, size: list<string>, color: list<string>, min_price: int|null, max_price: int|null, sort: string}
     */
    private function catalogFilters(Request $request): array
    {
        // Read raw query values: text filters ignore arrays; size and colour accept a short list of plain strings
        // (`?size[]=40&size[]=42`, or the older single `?size=42`) and drop anything nested or oversized.
        $text = function (string $key, int $max) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
        };
        $choices = function (string $key, int $maxLength) use ($request): array {
            $values = $request->query($key);
            $values = is_array($values) ? $values : [$values];

            return collect($values)
                ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
                ->map(fn (string $value): string => mb_substr(trim($value), 0, $maxLength))
                ->unique()
                ->take(self::MAX_CHOICES)
                ->values()
                ->all();
        };
        $price = function (string $key) use ($request): ?int {
            $value = $request->query($key);

            return is_string($value) && ctype_digit($value) ? (int) $value : null;
        };
        $sort = $text('sort', 20);

        return [
            'q' => $text('q', 100),
            'category' => $text('category', 100),
            'brand' => $text('brand', 100),
            'gender' => Gender::tryFrom($text('gender', 10)),
            'size' => $choices('size', 20),
            'color' => $choices('color', 40),
            'min_price' => $price('min_price'),
            'max_price' => $price('max_price'),
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'newest',
        ];
    }

    public function show(Product $product): View
    {
        $product = Product::publiclyVisible()
            ->with([...self::CARD_RELATIONS, 'activeVariants', 'sizeChart', 'category.sizeChart'])
            ->whereKey($product->id)
            ->firstOrFail();

        $viewedProducts = session()->get('viewed_products', []);

        if (! in_array($product->id, $viewedProducts, true)) {
            $product->increment('views_count');
            session()->put('viewed_products', [...$viewedProducts, $product->id]);
        }

        $relatedProducts = Product::publiclyVisible()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->withCardData()
            ->latest()
            ->take(4)
            ->get();

        $reviews = $product->reviews()->visible()->with('user', 'orderItem')->latest('id')->limit(10)->get();
        $rating = $product->reviews()->visible()->selectRaw('count(*) as total, avg(rating) as average')->first();
        $isWishlisted = auth()->user()?->wishlist()->whereKey($product->id)->exists() ?? false;

        return view('public.catalog.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'reviews' => $reviews,
            'reviewCount' => (int) $rating->total,
            'averageRating' => $rating->total > 0 ? round((float) $rating->average, 1) : null,
            'isWishlisted' => $isWishlisted,
        ]);
    }
}
