<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('recorded_at'); // UTC
            $table->unsignedSmallInteger('us_aqi')->nullable();
            $table->decimal('pm1_0', 7, 2)->nullable();
            $table->decimal('pm2_5', 7, 2)->nullable();
            $table->decimal('pm10', 7, 2)->nullable();
            $table->unsignedSmallInteger('co2')->nullable();      // ppm
            $table->unsignedMediumInteger('tvoc')->nullable();    // ppb
            $table->decimal('temperature', 5, 2)->nullable();     // °C
            $table->decimal('humidity', 5, 2)->nullable();        // %RH
            $table->decimal('pressure', 6, 1)->nullable();        // hPa
            $table->smallInteger('rssi')->nullable();             // dBm
            $table->timestamps();

            // Device retries after a dropped response must not duplicate data.
            $table->unique(['device_id', 'recorded_at']);
            $table->index(['location_id', 'recorded_at']);
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};
