<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\Gender;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Select options for the shared product form, used by the seller and admin product controllers.
 */
trait ProvidesProductFormOptions
{
    /**
     * @return array{categories: Collection<int, Category>, brands: Collection<int, Brand>, genders: list<Gender>}
     */
    protected function productFormOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'genders' => Gender::cases(),
        ];
    }
}
