<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('checkout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_cost');
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedSmallInteger('commission_bp');
            $table->unsignedBigInteger('commission_amount');
            $table->unsignedBigInteger('seller_net');
            $table->string('status', 20)->default('pending_payment');
            $table->string('courier_code', 20);
            $table->string('courier_name');
            $table->string('courier_service', 50);
            $table->string('shipping_etd', 50)->nullable();
            $table->unsignedInteger('weight_grams');
            $table->string('tracking_number', 100)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
            $table->index(['status', 'shipped_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
