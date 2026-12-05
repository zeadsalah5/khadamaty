<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('area_service_pages', 'body_only')) {
            Schema::table('area_service_pages', function (Blueprint $table) {
                $table->boolean('body_only')->default(false)->after('intro');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('area_service_pages', 'body_only')) {
            Schema::table('area_service_pages', fn (Blueprint $table) => $table->dropColumn('body_only'));
        }
    }
};
