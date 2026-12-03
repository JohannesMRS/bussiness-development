<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Concerns\ProvidesProductFormOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ProvidesProductFormOptions;

    public function __construct(private ProductService $products) {}

    public function index(Request $request): View
    {
        $products = Product::whereBelongsTo($request->user(), 'seller')
            ->with(['category', 'brand', 'images', 'activeVariants'])
            ->latest()
            ->paginate(15);

        return view('seller.product.index', compact('products'));
    }

    public function create(): View
    {
        return view('seller.product.create', $this->productFormOptions());
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->products->create(
            $request->user(),
            $request->productAttributes(),
            $request->variantRows(),
            $request->file('images', []),
            $request->validated('size_chart'),
            Product::STATUS_PENDING,
        );

        return redirect()->route('seller.product.index')->with('success', 'Produk berhasil diajukan untuk ditinjau.');
    }

    public function show(Request $request, Product $product): View
    {
        $this->ensureOwnership($request, $product);
        $product->load(['category', 'brand', 'images', 'activeVariants', 'sizeChart']);

        return view('seller.product.show', compact('product'));
    }

    public function edit(Request $request, Product $product): View
    {
        $this->ensureOwnership($request, $product);
        $product->load(['images', 'activeVariants', 'sizeChart']);

        return view('seller.product.edit', ['product' => $product, ...$this->productFormOptions()]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update(
            $product,
            $request->productAttributes(),
            $request->variantRows(),
            $request->file('images', []),
            $request->removedImageIds(),
            $request->validated('size_chart'),
            sendChangesToReview: true,
        );

        return redirect()->route('seller.product.edit', $product)->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwnership($request, $product);
        $this->products->delete($product);

        return redirect()->route('seller.product.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function ensureOwnership(Request $request, Product $product): void
    {
        abort_unless($product->user_id === $request->user()->id, 404);
    }
}
