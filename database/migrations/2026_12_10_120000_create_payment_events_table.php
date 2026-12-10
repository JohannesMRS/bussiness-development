<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Audit trail of every payment notification / status check received from the gateway (I-24).
        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('checkout_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_code', 100)->nullable()->index();
            $table->string('source', 20); // notification | status_check
            $table->string('transaction_status', 30)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->unsignedBigInteger('gross_amount')->nullable();
            $table->boolean('signature_valid');
            $table->string('outcome', 30)->index(); // processed | amount_mismatch | rejected_signature | unknown_order
            $table->json('payload')->nullable(); // only kept when the signature was valid
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
