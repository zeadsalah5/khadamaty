<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - الماركات: صورة غلاف اختيارية + وصفها (alt).
 * - المقالات: وصف صورة الغلاف (alt) منفصل عن العنوان (فاضي = العنوان زي الأول).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (! Schema::hasColumn('brands', 'cover')) {
                $table->string('cover', 255)->nullable()->after('logo');
            }
            if (! Schema::hasColumn('brands', 'cover_alt')) {
                $table->string('cover_alt', 255)->nullable()->after('cover');
            }
        });

        Schema::table('posts', function (Blueprint $table) {
            if (! Schema::hasColumn('posts', 'cover_alt')) {
                $table->string('cover_alt', 255)->nullable()->after('cover');
            }
        });
    }

    public function down(): void
    {
        Schema::table('brands', fn (Blueprint $table) => $table->dropColumn(['cover', 'cover_alt']));
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('cover_alt'));
    }
};
