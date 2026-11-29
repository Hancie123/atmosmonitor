<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->nullable()->index();
            $table->string('name', 120);
            $table->string('region', 120)->nullable();
            $table->string('country', 120)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('is_favorite')->default(false)->index();
            $table->dateTime('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
