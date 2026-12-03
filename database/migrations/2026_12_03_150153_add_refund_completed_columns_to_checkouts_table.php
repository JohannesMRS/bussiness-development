<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->timestamp('refund_completed_at')->nullable()->after('refund_required_at');
            $table->foreignId('refund_completed_by')->nullable()->after('refund_completed_at')->constrained('users')->nullOnDelete();
            $table->string('refund_note', 500)->nullable()->after('refund_completed_by');
        });
    }

    public function down(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_completed_by');
            $table->dropColumn(['refund_completed_at', 'refund_note']);
        });
    }
};
