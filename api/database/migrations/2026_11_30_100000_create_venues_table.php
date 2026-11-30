<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cụm sân (VD: "Sân bóng Hoàng Mai") — một chủ sân có thể có nhiều cụm.
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('address');
            $table->string('district', 100)->index();
            $table->string('city', 100)->index();
            $table->string('phone', 20)->nullable();
            $table->text('description')->nullable();
            $table->time('open_time')->default('06:00');
            $table->time('close_time')->default('23:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Sân con trong cụm (Sân 1, Sân 2...).
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sport_type', 30)->index();
            $table->unsignedInteger('base_price_per_hour'); // VND
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Giá theo khung giờ / ngày (giờ vàng, cuối tuần...).
        Schema::create('price_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->string('day_type', 10); // weekday | weekend
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('price_per_hour');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('total_price');
            $table->unsignedInteger('deposit_amount');
            $table->unsignedInteger('refund_amount')->default(0);
            $table->string('status', 20)->index();
            $table->dateTime('expires_at')->nullable()->index();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            // Phục vụ truy vấn kiểm tra trùng lịch.
            $table->index(['court_id', 'starts_at', 'ends_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20); // vnpay
            $table->string('txn_ref', 50)->unique();
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending'); // pending | success | failed
            $table->string('provider_transaction_no')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('price_rules');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('venues');
    }
};
