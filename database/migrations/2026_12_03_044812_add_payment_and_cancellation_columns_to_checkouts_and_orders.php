<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->string('payment_token')->nullable()->after('gateway_reference');
            $table->string('payment_redirect_url', 500)->nullable()->after('payment_token');
            $table->string('payment_type', 50)->nullable()->after('payment_redirect_url');
            $table->timestamp('closed_at')->nullable()->after('paid_at');
            // Set when money arrives for a checkout that was already closed: the admin must refund it by hand.
            $table->timestamp('refund_required_at')->nullable()->after('closed_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable()->after('tracking_number');
            $table->timestamp('cancelled_at')->nullable()->after('completed_at');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable()->after('cancelled_by');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['paid_at', 'cancelled_at', 'cancellation_reason']);
        });

        Schema::table('checkouts', function (Blueprint $table) {
            $table->dropColumn(['payment_token', 'payment_redirect_url', 'payment_type', 'closed_at', 'refund_required_at']);
        });
    }
};
