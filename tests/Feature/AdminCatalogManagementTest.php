<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\SizeChart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_creates_a_category_with_a_default_size_chart(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Running Shoes',
            'size_chart' => "EU, Panjang kaki (cm)\n40, 25\n41, 25.7",
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::sole();
        $this->assertSame('running-shoes', $category->slug);
        $this->assertSame(['EU', 'Panjang kaki (cm)'], $category->sizeChart->headers);
        $this->assertSame([['40', '25'], ['41', '25.7']], $category->sizeChart->rows);

        $this->actingAs($this->admin)->get(route('admin.categories.edit', $category))->assertOk()->assertSee('41, 25.7');
    }

    public function test_category_size_chart_and_slug_are_validated(): void
    {
        Category::factory()->create(['name' => 'Hoodie', 'slug' => 'hoodie']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Hoodie'])->assertSessionHasErrors('slug');
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Crewneck', 'size_chart' => "Ukuran, Lebar\nM, 52, 70"])->assertSessionHasErrors('size_chart');

        $this->assertSame(1, Category::count());
    }

    public function test_clearing_the_size_chart_removes_it(): void
    {
        $category = Category::factory()->create();
        SizeChart::factory()->create(['category_id' => $category->id, 'product_id' => null]);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), ['name' => 'Baru', 'slug' => $category->slug, 'size_chart' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame('Baru', $category->fresh()->name);
        $this->assertSame(0, SizeChart::count());
    }

    public function test_categories_and_brands_in_use_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['brand_id' => Brand::factory()]);
        $unusedCategory = Category::factory()->create();
        $unusedBrand = Brand::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $product->category_id))->assertSessionHasErrors('category');
        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $product->brand_id))->assertSessionHasErrors('brand');
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $unusedCategory))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $unusedBrand))->assertSessionHasNoErrors();

        $this->assertModelExists($product->category);
        $this->assertModelExists($product->brand);
        $this->assertModelMissing($unusedCategory);
        $this->assertModelMissing($unusedBrand);
    }

    public function test_admin_creates_and_renames_brands_with_unique_slugs(): void
    {
        $this->actingAs($this->admin)->post(route('admin.brands.store'), ['name' => 'North Lane'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.brands.store'), ['name' => 'north lane'])->assertSessionHasErrors('slug');

        $brand = Brand::sole();
        $this->assertSame('north-lane', $brand->slug);

        $this->actingAs($this->admin)->put(route('admin.brands.update', $brand), ['name' => 'Northlane'])->assertSessionHasNoErrors();
        $this->assertSame(['Northlane', 'northlane'], [$brand->fresh()->name, $brand->fresh()->slug]);
        $this->actingAs($this->admin)->get(route('admin.brands.index'))->assertOk()->assertSee('Northlane');
    }

    public function test_admin_hides_and_restores_a_review(): void
    {
        $review = Review::factory()->create(['body' => 'Spam tautan murah']);

        $this->actingAs($this->admin)->get(route('admin.reviews.index'))->assertOk()->assertSee('Spam tautan murah');
        $this->actingAs($this->admin)->patch(route('admin.reviews.toggle', $review))->assertRedirect();
        $this->assertNotNull($review->fresh()->hidden_at);
        $this->assertSame(0, Review::visible()->count());

        $this->actingAs($this->admin)->get(route('admin.reviews.index', ['filter' => 'hidden']))->assertSee('Spam tautan murah');

        $this->actingAs($this->admin)->patch(route('admin.reviews.toggle', $review));
        $this->assertNull($review->fresh()->hidden_at);
        $this->assertModelExists($review);
    }

    public function test_non_admins_cannot_manage_the_catalog_or_reviews(): void
    {
        $review = Review::factory()->create();
        $category = Category::factory()->create();

        foreach ([User::factory()->seller()->create(), User::factory()->customer()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.brands.store'), ['name' => 'X'])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.categories.destroy', $category))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.reviews.toggle', $review))->assertForbidden();
        }

        $this->assertNull($review->fresh()->hidden_at);
        $this->assertModelExists($category);
        $this->assertSame(0, Brand::count());
    }
}
