<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ربط المقالة بماركة (اختياري): مسار التصفّح بيبقى الرئيسية › الماركات › {الماركة} › المقالة،
 * بوكس «كل خدمات {الماركة}»، ومقالات ذات صلة من نفس الماركة الأول.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('category_id')
                ->constrained('brands')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });
    }
};
