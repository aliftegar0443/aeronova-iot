<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('backfills legacy sensor timestamps into the interval columns', function () {
    $connectionName = 'sensor_interval_migration_test';
    $originalConnection = DB::getDefaultConnection();
    config([
        "database.connections.{$connectionName}" => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);
    DB::purge($connectionName);

    Schema::connection($connectionName)->create('sensor_logs', function (Blueprint $table): void {
        $table->id();
        $table->float('temperature');
        $table->float('humidity');
        $table->unsignedInteger('distance');
        $table->unsignedInteger('gas_level');
        $table->boolean('relay_status');
        $table->timestamps();
    });

    DB::connection($connectionName)->table('sensor_logs')->insert([
        'temperature' => 25,
        'humidity' => 50,
        'distance' => 100,
        'gas_level' => 400,
        'relay_status' => false,
        'created_at' => '2026-01-02 03:04:05',
        'updated_at' => '2026-01-02 03:05:06',
    ]);

    try {
        DB::setDefaultConnection($connectionName);
        $migration = require base_path('database/migrations/2026_12_07_063326_add_interval_compression_to_sensor_logs_table.php');
        $migration->up();

        $sensorLog = DB::table('sensor_logs')->first();

        expect($sensorLog->waktu_mulai)->toBe('2026-01-02 03:04:05')
            ->and($sensorLog->waktu_selesai)->toBe('2026-01-02 03:05:06')
            ->and($sensorLog->durasi_detik)->toBe(0);
    } finally {
        DB::setDefaultConnection($originalConnection);
        DB::purge($connectionName);
    }
});
