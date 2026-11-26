<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->string('kyc_status')->default('none');
            $table->string('ktp_path')->nullable();
            $table->string('selfie_path')->nullable();
            $table->timestamp('kyc_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'kyc_status', 'ktp_path', 'selfie_path', 'kyc_verified_at']);
        });
    }
};
