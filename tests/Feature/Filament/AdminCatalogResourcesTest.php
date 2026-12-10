<?php

namespace Tests\Feature\Filament;

use App\Filament\Admin\Resources\Brands\Pages\ManageBrands;
use App\Filament\Admin\Resources\Categories\Pages\ManageCategories;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeChart;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCatalogResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_creates_a_category_with_a_default_size_chart(): void
    {
        Livewire::test(ManageCategories::class)
            ->callAction(CreateAction::class, ['name' => 'Running Shoes', 'slug' => '', 'size_chart' => "EU, Panjang kaki (cm)\n40, 25\n41, 25.7"])
            ->assertHasNoFormErrors();

        $category = Category::sole();
        $this->assertSame('running-shoes', $category->slug);
        $this->assertSame(['EU', 'Panjang kaki (cm)'], $category->sizeChart->headers);
        $this->assertSame([['40', '25'], ['41', '25.7']], $category->sizeChart->rows);
    }

    public function test_category_size_chart_and_slug_are_validated(): void
    {
        Category::factory()->create(['slug' => 'hoodie']);

        Livewire::test(ManageCategories::class)
            ->callAction(CreateAction::class, ['name' => 'Crewneck', 'size_chart' => "Ukuran, Lebar\nM, 52, 70"])
            ->assertHasFormErrors(['size_chart']);
        Livewire::test(ManageCategories::class)
            ->callAction(CreateAction::class, ['name' => 'Hoodie', 'slug' => 'hoodie'])
            ->assertHasFormErrors(['slug']);
    }

    public function test_emptying_the_size_chart_removes_it(): void
    {
        $category = Category::factory()->create();
        SizeChart::factory()->create(['category_id' => $category->id, 'product_id' => null]);

        Livewire::test(ManageCategories::class)
            ->callAction(TestAction::make('edit')->table($category), ['name' => 'Baru', 'slug' => $category->slug, 'size_chart' => ''])
            ->assertHasNoFormErrors();

        $this->assertSame('Baru', $category->fresh()->name);
        $this->assertNull($category->fresh()->sizeChart);
    }

    public function test_categories_and_brands_in_use_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['brand_id' => Brand::factory()]);
        $unusedCategory = Category::factory()->create();
        $unusedBrand = Brand::factory()->create();

        Livewire::test(ManageCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($product->category))
            ->callAction(TestAction::make(DeleteAction::class)->table($unusedCategory));
        Livewire::test(ManageBrands::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($product->brand))
            ->callAction(TestAction::make(DeleteAction::class)->table($unusedBrand));

        $this->assertModelExists($product->category);
        $this->assertModelExists($product->brand);
        $this->assertModelMissing($unusedCategory);
        $this->assertModelMissing($unusedBrand);
    }

    public function test_admin_creates_and_renames_brands_with_unique_slugs(): void
    {
        Livewire::test(ManageBrands::class)->callAction(CreateAction::class, ['name' => 'North Lane'])->assertHasNoFormErrors();
        Livewire::test(ManageBrands::class)->callAction(CreateAction::class, ['name' => 'north lane'])->assertHasFormErrors(['name']);

        $brand = Brand::sole();
        $this->assertSame('north-lane', $brand->slug);

        Livewire::test(ManageBrands::class)
            ->callAction(TestAction::make('edit')->table($brand), ['name' => 'Northlane'])
            ->assertHasNoFormErrors();
        $this->assertSame(['Northlane', 'northlane'], [$brand->fresh()->name, $brand->fresh()->slug]);
    }
}
