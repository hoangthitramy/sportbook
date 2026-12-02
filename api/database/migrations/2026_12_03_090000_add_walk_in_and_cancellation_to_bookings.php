<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Đơn chủ sân đặt hộ (khách gọi điện, đến tại quầy) không gắn tài khoản khách.
            $table->foreignId('user_id')->nullable()->change();
            $table->string('channel', 20)->default('online')->after('user_id');
            $table->string('guest_name', 100)->nullable()->after('channel');
            $table->string('guest_phone', 20)->nullable()->after('guest_name');
            $table->foreignId('created_by')->nullable()->after('guest_phone')->constrained('users')->nullOnDelete();
            $table->string('cancelled_by', 20)->nullable()->after('cancelled_at');
            $table->string('cancel_reason', 255)->nullable()->after('cancelled_by');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['channel', 'guest_name', 'guest_phone', 'cancelled_by', 'cancel_reason']);
        });
    }
};
