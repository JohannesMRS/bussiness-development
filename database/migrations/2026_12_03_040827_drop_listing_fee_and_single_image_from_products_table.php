<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The listing fee (and its payment proof) is replaced by a per-transaction commission, and images now live in product_images.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(array_values(array_filter(
                ['fee_amount', 'payment_proof', 'image_url'],
                fn (string $column): bool => Schema::hasColumn('products', $column),
            )));
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('image_url')->nullable();
            $table->string('payment_proof')->nullable();
            $table->unsignedBigInteger('fee_amount')->default(0);
        });

        DB::table('product_images')
            ->where('sort_order', 0)
            ->orderBy('id')
            ->each(function (object $image): void {
                DB::table('products')->where('id', $image->product_id)->update(['image_url' => $image->path]);
            });
    }
};
