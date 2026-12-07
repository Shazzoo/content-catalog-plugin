<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every admin gets an own API key. The shared key of earlier versions
     * lapses: its columns are dropped, so it stops working on upgrade.
     */
    public function up(): void
    {
        Schema::create('content_catalog_api_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('key_hash', 64)->unique();
            $table->string('last_four', 4);
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('content_catalog_api_settings', function (Blueprint $table): void {
            $table->dropColumn(['api_key_hash', 'api_key_last_four', 'last_rotated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_catalog_api_settings', function (Blueprint $table): void {
            $table->string('api_key_hash', 64)->nullable();
            $table->string('api_key_last_four', 4)->nullable();
            $table->dateTime('last_rotated_at')->nullable();
        });

        Schema::dropIfExists('content_catalog_api_keys');
    }
};
