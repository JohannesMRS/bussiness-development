<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A size chart belongs to either a category (the default) or a single product (an override).
     */
    public function up(): void
    {
        Schema::create('size_charts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->json('headers');
            $table->json('rows');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_charts');
    }
};
