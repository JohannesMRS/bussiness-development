<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('size', 20);
            $table->string('color', 40);
            $table->string('color_hex', 7)->nullable();
            $table->string('sku', 100)->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedBigInteger('price_override')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'size', 'color']);
            $table->index(['size', 'is_active', 'stock']);
            $table->index(['color', 'is_active', 'stock']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
