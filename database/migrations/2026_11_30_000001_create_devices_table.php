<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('model', 60)->default('ESP32');
            // SHA-256 of the bearer token; the plain token is shown only once at provisioning.
            $table->char('token_hash', 64)->unique();
            $table->string('firmware_version', 40)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->dateTime('last_seen_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
