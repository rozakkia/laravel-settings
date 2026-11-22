<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table holding overridden config values.
     */
    public function up(): void
    {
        Schema::create(config('settings.table', 'settings'), function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drop the settings table.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('settings.table', 'settings'));
    }
};
