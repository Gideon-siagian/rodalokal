<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('kyc_rejection_reason', 300)->nullable();
            $table->timestamp('kyc_reviewed_at')->nullable();
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->string('status_reason', 300)->nullable()->after('status');
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cancel_reason', 300)->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'kyc_rejection_reason', 'kyc_reviewed_at']));
        Schema::table('partners', fn (Blueprint $table) => $table->dropColumn(['status_reason', 'reviewed_at']));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('cancel_reason'));
    }
};
