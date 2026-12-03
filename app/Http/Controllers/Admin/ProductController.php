<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ProvidesProductFormOptions;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Models\User;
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
        $status = $request->query('status');
        $status = is_string($status) ? $status : '';
        $products = Product::with(['seller', 'category', 'brand', 'images', 'activeVariants'])
            ->when(in_array($status, [Product::STATUS_PENDING, Product::STATUS_APPROVED, Product::STATUS_REJECTED], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.product.index', compact('products', 'status'));
    }

    public function create(): View
    {
        return view('admin.product.create', [
            'sellers' => User::sellers()->active()->orderBy('name')->get(),
            ...$this->productFormOptions(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $seller = User::sellers()->active()->findOrFail($request->validated('seller_id'));

        $this->products->create(
            $seller,
            $request->productAttributes(),
            $request->variantRows(),
            $request->file('images', []),
            $request->validated('size_chart'),
            Product::STATUS_APPROVED,
        );

        return redirect()->route('admin.product.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product): View
    {
        $product->load(['seller', 'category', 'brand', 'images', 'activeVariants', 'sizeChart']);

        return view('admin.product.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        $product->load(['seller', 'images', 'activeVariants', 'sizeChart']);

        return view('admin.product.edit', ['product' => $product, ...$this->productFormOptions()]);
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
            sendChangesToReview: false,
        );

        return redirect()->route('admin.product.edit', $product)->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()->route('admin.product.index')->with('success', 'Produk berhasil dihapus.');
    }

    public function approve(Product $product): RedirectResponse
    {
        $product->status = Product::STATUS_APPROVED;
        $product->rejection_reason = null;
        $product->save();

        return back()->with('success', 'Produk disetujui.');
    }

    public function reject(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
        ]);

        $product->status = Product::STATUS_REJECTED;
        $product->rejection_reason = $validated['rejection_reason'];
        $product->save();

        return back()->with('success', 'Produk ditolak.');
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        $product->is_featured = ! $product->is_featured;
        $product->save();

        return back()->with('success', 'Status rekomendasi produk diperbarui.');
    }
}
