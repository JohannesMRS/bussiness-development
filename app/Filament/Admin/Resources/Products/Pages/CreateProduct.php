<?php

namespace App\Filament\Admin\Resources\Products\Pages;

use App\Filament\Admin\Resources\Products\ProductResource;
use App\Filament\Support\ProductForm;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalog\ProductService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Products an admin adds for a shop are approved right away. */
class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        $seller = User::sellers()->active()->findOrFail($data['seller_id']);
        $parts = ProductForm::split($data);
        ProductForm::assertGalleryStaysValid(null, $parts);

        return app(ProductService::class)->create($seller, $parts['attributes'], $parts['variants'], $parts['images'], $parts['sizeChart'], Product::STATUS_APPROVED);
    }
}
