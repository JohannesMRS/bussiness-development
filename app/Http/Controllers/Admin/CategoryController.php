<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SizeChart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Categories with their default size chart (products can still override it with their own).
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->with('sizeChart')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($validated): void {
            $category = Category::create(['name' => $validated['name'], 'slug' => $validated['slug']]);
            $this->syncSizeChart($category, $validated['size_chart'] ?? null);
        });

        return redirect()->route('admin.categories.index')->with('status', 'Kategori dibuat.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category->load('sizeChart')]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validated($request, $category);

        DB::transaction(function () use ($category, $validated): void {
            $category->update(['name' => $validated['name'], 'slug' => $validated['slug']]);
            $this->syncSizeChart($category, $validated['size_chart'] ?? null);
        });

        return redirect()->route('admin.categories.index')->with('status', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => "Kategori {$category->name} masih dipakai produk, jadi tidak bisa dihapus."]);
        }

        DB::transaction(function () use ($category): void {
            $category->sizeChart()->delete();
            $category->delete();
        });

        return redirect()->route('admin.categories.index')->with('status', 'Kategori dihapus.');
    }

    /**
     * @return array{name: string, slug: string, size_chart?: string|null}
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name')))]);

        $validator = ValidatorFactory::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories', 'slug')->ignore($category)],
            'size_chart' => ['nullable', 'string', 'max:5000'],
        ])->after(function (Validator $validator) use ($request): void {
            $text = $request->input('size_chart');

            if (is_string($text) && trim($text) !== '' && ! SizeChart::isValidText($text)) {
                $validator->errors()->add('size_chart', 'Size chart harus berisi baris judul dan minimal satu baris data, dengan jumlah kolom yang sama di setiap baris.');
            }
        });

        return $validator->validate();
    }

    private function syncSizeChart(Category $category, ?string $text): void
    {
        $chart = SizeChart::parseText($text);

        if ($chart === null) {
            $category->sizeChart()->delete();

            return;
        }

        $category->sizeChart()->updateOrCreate([], $chart);
    }
}
