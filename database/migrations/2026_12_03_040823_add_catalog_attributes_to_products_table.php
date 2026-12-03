<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('brand_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->string('gender', 10)->default('unisex')->after('brand_id');
            $table->string('material')->nullable()->after('full_description');
            $table->unsignedBigInteger('compare_at_price')->nullable()->after('price');
            $table->unsignedInteger('weight_grams')->default(1000)->after('compare_at_price');
            $table->index(['status', 'brand_id']);
            $table->index(['status', 'gender']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['status', 'brand_id']);
            $table->dropIndex(['status', 'gender']);
            $table->dropConstrainedForeignId('brand_id');
            $table->dropColumn(['gender', 'material', 'compare_at_price', 'weight_grams']);
        });
    }
};
