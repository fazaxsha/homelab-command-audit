<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_feed', function (Blueprint $table) {
            // Penanda bahwa event ini sudah dikirim notifikasi Telegram.
            // NULL = belum; timestamp = sudah (mencegah notifikasi ganda).
            $table->timestamp('notified_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('activity_feed', function (Blueprint $table) {
            $table->dropColumn('notified_at');
        });
    }
};
