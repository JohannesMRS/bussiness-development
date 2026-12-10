<?php

namespace App\Filament\Seller\Resources\Products\Pages;

use App\Filament\Seller\Resources\Products\ProductResource;
use App\Filament\Support\ProductForm;
use App\Models\Product;
use App\Services\Catalog\ProductService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** A seller's new product waits for the admin's approval before it is listed. */
class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected static ?string $title = 'Ajukan produk';

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        $parts = ProductForm::split($data);
        ProductForm::assertGalleryStaysValid(null, $parts);

        return app(ProductService::class)->create(auth()->user(), $parts['attributes'], $parts['variants'], $parts['images'], $parts['sizeChart'], Product::STATUS_PENDING);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Produk diajukan. Admin akan memeriksanya sebelum tayang.';
    }
}
