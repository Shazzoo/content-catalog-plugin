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
        Schema::table('content_catalog_api_request_logs', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('purpose')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_catalog_api_request_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
