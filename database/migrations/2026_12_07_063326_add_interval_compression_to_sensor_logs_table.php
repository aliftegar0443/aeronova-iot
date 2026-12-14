<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sensor_logs', function (Blueprint $table) {
            $table->dateTime('waktu_mulai')->nullable()->index();
            $table->dateTime('waktu_selesai')->nullable()->index();
            $table->unsignedInteger('durasi_detik')->default(0);
        });

        DB::table('sensor_logs')
            ->whereNull('waktu_mulai')
            ->update(['waktu_mulai' => DB::raw('created_at')]);

        DB::table('sensor_logs')
            ->whereNull('waktu_selesai')
            ->update(['waktu_selesai' => DB::raw('COALESCE(updated_at, created_at)')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sensor_logs', function (Blueprint $table) {
            $table->dropIndex(['waktu_mulai']);
            $table->dropIndex(['waktu_selesai']);
            $table->dropColumn(['waktu_mulai', 'waktu_selesai', 'durasi_detik']);
        });
    }
};
