<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->unsignedInteger('approved_amount')->nullable();
            $table->string('description', 500);
            $table->json('photos');
            $table->string('status')->index();
            $table->string('customer_note', 500)->nullable();
            $table->string('admin_note', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('deposit_deduction')->default(0);
            $table->timestamp('deposit_settled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['deposit_deduction', 'deposit_settled_at']));
        Schema::dropIfExists('damage_claims');
    }
};
