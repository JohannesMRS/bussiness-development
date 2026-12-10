<?php

namespace App\Filament\Seller\Resources\Products\Pages;

use App\Filament\Seller\Resources\Products\ProductResource;
use App\Filament\Support\ProductForm;
use App\Services\Catalog\ProductService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/** Reviewed fields send an approved product back to review; any edit resubmits a rejected one (ProductService decides). */
class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return ProductForm::fill($this->record);
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $parts = ProductForm::split($data);
        ProductForm::assertGalleryStaysValid($record, $parts);

        return app(ProductService::class)->update($record, $parts['attributes'], $parts['variants'], $parts['images'], $parts['removed'], $parts['sizeChart'], sendChangesToReview: true);
    }
}
