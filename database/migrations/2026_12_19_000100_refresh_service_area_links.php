<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * سطر روابط المناطق في محتوى «إصلاح أعطال التكييف» كان فيه 14 منطقة من 21 صفحة منشورة.
 * بنكمّله (وكل الخدمات اللي فيها نفس السطر) بكل صفحات (منطقة × خدمة) المنشورة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('khadamaty:refresh-area-links');
    }

    public function down(): void
    {
        // تعديل محتوى — مالوش رجوع آلي.
    }
};
