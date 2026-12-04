<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The write budget of the API (link creation and updates) per service:
 * empty keeps the default of Service::DEFAULT_WRITE_LIMIT_PER_MINUTE.
 */
return new class extends Migration
{
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn('write_limit_per_minute');
        });
    }

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->unsignedInteger('write_limit_per_minute')->nullable();
        });
    }
};
