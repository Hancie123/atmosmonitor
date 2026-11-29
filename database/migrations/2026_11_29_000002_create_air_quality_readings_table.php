<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('air_quality_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->dateTime('measured_at'); // UTC; DATETIME avoids MariaDB's implicit ON UPDATE CURRENT_TIMESTAMP
            $table->unsignedSmallInteger('us_aqi')->nullable();
            $table->unsignedSmallInteger('european_aqi')->nullable();
            $table->decimal('pm2_5', 8, 2)->nullable();
            $table->decimal('pm10', 8, 2)->nullable();
            $table->decimal('ozone', 8, 2)->nullable();
            $table->decimal('nitrogen_dioxide', 8, 2)->nullable();
            $table->decimal('sulphur_dioxide', 8, 2)->nullable();
            $table->decimal('carbon_monoxide', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['location_id', 'measured_at']);
            $table->index('measured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('air_quality_readings');
    }
};
