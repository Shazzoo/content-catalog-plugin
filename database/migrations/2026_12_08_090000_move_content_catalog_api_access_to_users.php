<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every admin turns the API on and off for their own key, with their own
     * timer. The site-wide settings row is dropped, so after the upgrade the
     * API is off for everyone until an admin turns it on for themselves.
     */
    public function up(): void
    {
        Schema::table('content_catalog_api_keys', function (Blueprint $table): void {
            $table->string('key_hash', 64)->nullable()->change();
            $table->string('last_four', 4)->nullable()->change();
            $table->dateTime('key_created_at')->nullable();
            $table->boolean('enabled')->default(false);
            $table->dateTime('expires_at')->nullable()->index();
            $table->boolean('disable_after_enabled')->default(true);
            $table->unsignedInteger('disable_after_hours')->nullable()->default(24);
        });

        DB::table('content_catalog_api_keys')->update(['key_created_at' => DB::raw('created_at')]);

        Schema::dropIfExists('content_catalog_api_settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('content_catalog_api_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();
            $table->boolean('disable_after_enabled')->default(true);
            $table->unsignedInteger('disable_after_hours')->nullable()->default(24);
        });

        DB::table('content_catalog_api_keys')->whereNull('key_hash')->delete();

        Schema::table('content_catalog_api_keys', function (Blueprint $table): void {
            $table->dropIndex(['expires_at']);
            $table->dropColumn(['key_created_at', 'enabled', 'expires_at', 'disable_after_enabled', 'disable_after_hours']);
        });

        Schema::table('content_catalog_api_keys', function (Blueprint $table): void {
            $table->string('key_hash', 64)->nullable(false)->change();
            $table->string('last_four', 4)->nullable(false)->change();
        });
    }
};
