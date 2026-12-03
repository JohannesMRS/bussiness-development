<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Products move from a single image_url column to an ordered gallery; existing images become the first gallery item.
     */
    public function up(): void
    {
        if (Schema::hasTable('product_images')) {
            // Some databases still hold this table from an older, uncommitted migration
            // (2026_10_01_000004_create_product_images_table) with extra gallery rows. Same shape
            // except for the column name, so adopt it and keep those rows.
            if (Schema::hasColumn('product_images', 'image_path') && ! Schema::hasColumn('product_images', 'path')) {
                Schema::table('product_images', function (Blueprint $table): void {
                    $table->renameColumn('image_path', 'path');
                });
            }
        } else {
            Schema::create('product_images', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('path');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['product_id', 'sort_order']);
            });
        }

        if (Schema::hasColumn('products', 'image_url')) {
            DB::table('products')
                ->whereNotNull('image_url')
                ->orderBy('id')
                ->each(function (object $product): void {
                    DB::table('product_images')->insert([
                        'product_id' => $product->id,
                        'path' => $product->image_url,
                        'sort_order' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
