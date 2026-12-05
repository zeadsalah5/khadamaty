<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('area_service_pages', 'image')) {
            Schema::table('area_service_pages', function (Blueprint $table) {
                $table->string('image')->nullable()->after('faqs');
                $table->string('image_alt', 160)->nullable()->after('image');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('area_service_pages', 'image')) {
            Schema::table('area_service_pages', fn (Blueprint $table) => $table->dropColumn(['image', 'image_alt']));
        }
    }
};
