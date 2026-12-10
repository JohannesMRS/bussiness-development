<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Seller onboarding: a self-registered seller is `pending` until an admin approves the application.
        Schema::table('users', function (Blueprint $table): void {
            $table->string('seller_status', 20)->nullable()->index(); // pending | approved | rejected (sellers only)
            $table->timestamp('seller_reviewed_at')->nullable();
            $table->string('seller_rejection_reason', 500)->nullable();
        });

        // Sellers that already exist were created by an admin: they stay approved.
        DB::table('users')->where('role', 'seller')->update(['seller_status' => 'approved', 'seller_reviewed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['seller_status', 'seller_reviewed_at', 'seller_rejection_reason']);
        });
    }
};
