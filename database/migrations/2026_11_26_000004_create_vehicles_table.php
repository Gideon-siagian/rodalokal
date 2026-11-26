<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained();
            $table->string('type');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('transmission');
            $table->string('capacity_label');
            $table->unsignedInteger('price_per_day');
            $table->unsignedInteger('deposit')->default(0);
            $table->unsignedInteger('delivery_fee')->nullable();
            $table->boolean('with_driver')->default(false);
            $table->string('plate');
            $table->json('features')->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('gps_device_id')->nullable()->unique();
            $table->string('gps_device_token', 64)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
