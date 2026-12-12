<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('code')->unique(); // order_id di Midtrans
            $table->unsignedInteger('total_amount');
            $table->string('payment_status', 20)->default('pending'); // pending | paid | failed
            $table->string('payment_method')->nullable();
            $table->string('snap_token')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at');
            $table->timestamps();

            $table->index(['payment_status', 'expired_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
