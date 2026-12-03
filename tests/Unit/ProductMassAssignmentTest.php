<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\TestCase;

class ProductMassAssignmentTest extends TestCase
{
    public function test_mass_assignment_cannot_set_product_owner_or_approval_flags(): void
    {
        $product = new Product;
        $product->fill([
            'user_id' => 999,
            'slug' => 'forced-slug',
            'status' => Product::STATUS_APPROVED,
            'rejection_reason' => 'x',
            'is_featured' => true,
            'views_count' => 50,
        ]);

        $this->assertSame([], $product->getAttributes());
    }
}
