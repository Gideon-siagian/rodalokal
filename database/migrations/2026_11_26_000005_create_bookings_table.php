<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('vehicle_id')->constrained();
            $table->foreignId('partner_id')->constrained();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->boolean('deliver')->default(false);
            $table->string('delivery_address')->nullable();
            $table->string('note')->nullable();
            $table->unsignedInteger('price_per_day');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedInteger('service_fee');
            $table->unsignedInteger('total');
            $table->unsignedInteger('deposit')->default(0);
            $table->decimal('commission_rate', 4, 3);
            $table->unsignedInteger('commission_amount');
            $table->unsignedInteger('partner_payout');
            $table->string('status')->index();
            $table->string('payment_method');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('confirm_deadline')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('refund_percent')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->string('payout_status')->default('held');
            $table->timestamp('gps_consent_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('review')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
