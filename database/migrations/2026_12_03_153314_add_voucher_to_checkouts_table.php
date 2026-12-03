<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('discount_total')->constrained()->nullOnDelete();
            $table->string('voucher_code', 40)->nullable()->after('voucher_id');
            $table->index(['voucher_id', 'payment_status']);
        });
    }

    public function down(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->dropIndex(['voucher_id', 'payment_status']);
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn('voucher_code');
        });
    }
};
