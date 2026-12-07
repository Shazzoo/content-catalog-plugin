<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New installs turn the API off 24 hours after it is enabled. Existing
     * settings rows keep their own choice.
     */
    public function up(): void
    {
        Schema::table('content_catalog_api_settings', function (Blueprint $table): void {
            $table->boolean('disable_after_enabled')->default(true)->change();
            $table->unsignedInteger('disable_after_hours')->nullable()->default(24)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_catalog_api_settings', function (Blueprint $table): void {
            $table->boolean('disable_after_enabled')->default(false)->change();
            $table->unsignedInteger('disable_after_hours')->nullable()->default(null)->change();
        });
    }
};
