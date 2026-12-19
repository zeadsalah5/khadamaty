<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** صورة اختيارية لصفحات (ماركة × خدمة) + النص البديل بتاعها. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brand_service_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('brand_service_pages', 'image')) {
                $table->string('image', 255)->nullable()->after('h1');
            }
            if (! Schema::hasColumn('brand_service_pages', 'image_alt')) {
                $table->string('image_alt', 255)->nullable()->after('image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('brand_service_pages', function (Blueprint $table) {
            $table->dropColumn(['image', 'image_alt']);
        });
    }
};
