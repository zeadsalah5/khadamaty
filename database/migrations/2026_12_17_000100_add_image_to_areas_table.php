<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** صورة اختيارية لصفحة المنطقة (/areas/{slug}) + النص البديل بتاعها. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            if (! Schema::hasColumn('areas', 'image')) {
                $table->string('image', 255)->nullable()->after('h1');
            }
            if (! Schema::hasColumn('areas', 'image_alt')) {
                $table->string('image_alt', 255)->nullable()->after('image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn(['image', 'image_alt']);
        });
    }
};
