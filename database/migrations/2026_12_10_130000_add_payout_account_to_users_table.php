<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The seller's default payout account (I-27). Each payout still keeps its own snapshot of the account used.
        Schema::table('users', function (Blueprint $table): void {
            $table->string('payout_bank_name', 100)->nullable();
            $table->string('payout_account_name', 150)->nullable();
            $table->string('payout_account_number', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['payout_bank_name', 'payout_account_name', 'payout_account_number']);
        });
    }
};
