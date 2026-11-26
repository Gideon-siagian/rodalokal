<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sender');
            $table->text('body');
            $table->boolean('was_masked')->default(false);
            $table->timestamps();
            $table->index(['vehicle_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
