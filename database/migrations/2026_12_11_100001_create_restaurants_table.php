<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address');
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->time('open_time');
            $table->time('close_time');
            $table->boolean('is_open')->default(false);
            $table->boolean('is_active')->default(true); // dinonaktifkan super admin (FR-37)
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
