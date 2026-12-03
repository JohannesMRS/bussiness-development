<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes products together with their gallery, variants and size chart, for both sellers and admins.
 */
class ProductService
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $variantRows
     * @param  list<UploadedFile>  $images
     */
    public function create(User $seller, array $attributes, array $variantRows, array $images, ?string $sizeChartText, string $status): Product
    {
        $storedPaths = $this->storeImages($images);

        try {
            return DB::transaction(function () use ($seller, $attributes, $variantRows, $storedPaths, $sizeChartText, $status): Product {
                $product = $seller->products()->make($attributes);
                $product->slug = Product::makeUniqueSlug($product->title);
                $product->status = $status;
                $product->rejection_reason = null;
                $product->is_featured = false;
                $product->views_count = 0;
                $product->save();

                $this->attachImages($product, $storedPaths);
                $this->syncVariants($product, $variantRows);
                $this->syncSizeChart($product, $sizeChartText);

                return $product;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $variantRows
     * @param  list<UploadedFile>  $newImages
     * @param  list<int>  $removedImageIds
     * @param  bool  $sendChangesToReview  True when a seller edits: reviewed changes put an approved product back to pending, and any edit resubmits a rejected one.
     */
    public function update(
        Product $product,
        array $attributes,
        array $variantRows,
        array $newImages,
        array $removedImageIds,
        ?string $sizeChartText,
        bool $sendChangesToReview,
    ): Product {
        $storedPaths = $this->storeImages($newImages);
        $removedPaths = $product->images()->whereKey($removedImageIds)->pluck('path')->all();

        try {
            DB::transaction(function () use ($product, $attributes, $variantRows, $storedPaths, $removedImageIds, $sizeChartText, $sendChangesToReview): void {
                $product->fill($attributes);

                if ($product->isDirty('title')) {
                    $product->slug = Product::makeUniqueSlug($product->title, $product->id);
                }

                $galleryChanged = $storedPaths !== [] || $removedImageIds !== [];

                if ($sendChangesToReview) {
                    $this->applyReviewRules($product, $galleryChanged);
                }

                $product->save();

                $product->images()->whereKey($removedImageIds)->delete();
                $this->attachImages($product, $storedPaths);
                $this->syncVariants($product, $variantRows);
                $this->syncSizeChart($product, $sizeChartText);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('public')->delete($removedPaths);

        return $product;
    }

    public function delete(Product $product): void
    {
        $paths = $product->images()->pluck('path')->all();

        $product->delete();

        Storage::disk('public')->delete($paths);
    }

    private function applyReviewRules(Product $product, bool $galleryChanged): void
    {
        $reviewedChange = $galleryChanged || $product->isDirty(Product::REVIEWED_FIELDS);

        if ($product->status === Product::STATUS_REJECTED
            || ($product->status === Product::STATUS_APPROVED && $reviewedChange)) {
            $product->status = Product::STATUS_PENDING;
            $product->rejection_reason = null;
        }
    }

    /**
     * @param  list<UploadedFile>  $images
     * @return list<string>
     */
    private function storeImages(array $images): array
    {
        return array_map(fn (UploadedFile $image): string => $image->store('products', 'public'), $images);
    }

    /**
     * @param  list<string>  $paths
     */
    private function attachImages(Product $product, array $paths): void
    {
        $nextOrder = ((int) $product->images()->max('sort_order')) + ($product->images()->exists() ? 1 : 0);

        foreach ($paths as $offset => $path) {
            $product->images()->create(['path' => $path, 'sort_order' => $nextOrder + $offset]);
        }
    }

    /**
     * Rows with an id update that variant; rows without one create a variant; variants missing from the rows are removed.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $keptIds = collect($rows)->pluck('id')->filter()->map(fn (mixed $id): int => (int) $id)->all();

        // Delete first so a removed size/colour can be re-added in the same request without hitting the unique index.
        $product->variants()->whereNotIn('id', $keptIds)->delete();

        $existing = $product->variants()->get()->keyBy('id');

        foreach ($rows as $row) {
            $variant = isset($row['id']) ? $existing->get((int) $row['id']) : $product->variants()->make();
            $size = trim((string) $row['size']);
            $color = trim((string) $row['color']);

            $variant->fill([
                'size' => $size,
                'color' => $color,
                'color_hex' => $row['color_hex'] ?? null,
                'stock' => (int) $row['stock'],
                'price_override' => isset($row['price_override']) ? (int) $row['price_override'] : null,
            ]);
            $variant->sku = ProductVariant::makeSku($product->id, $size, $color);
            $variant->is_active = true;
            $variant->save();
        }
    }

    private function syncSizeChart(Product $product, ?string $text): void
    {
        $chart = SizeChart::parseText($text);

        if ($chart === null) {
            $product->sizeChart()->delete();

            return;
        }

        $product->sizeChart()->updateOrCreate([], $chart);
    }
}
