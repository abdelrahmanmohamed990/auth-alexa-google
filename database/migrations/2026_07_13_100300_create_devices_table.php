<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->unique(); // ID reported to Alexa/Google
            $table->string('name');
            $table->string('type'); // light, switch, thermostat, outlet
            $table->string('manufacturer')->default('FakeHome Corp');
            $table->string('model')->default('FH-Smart-V1');
            $table->string('description')->nullable();
            $table->boolean('is_reachable')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
