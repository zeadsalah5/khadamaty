<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** H1 صفحة الماركة من الداشبورد. فاضي = الشكل القديم («خدمات/صيانة تكييفات {الماركة}»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('h1', 90)->nullable()->after('name_ar');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('h1');
        });
    }
};
