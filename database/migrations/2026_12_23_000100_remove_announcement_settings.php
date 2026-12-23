<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** شريط الإعلان اتشال من التمبلت والداشبورد — بنمسح قيمه القديمة من جدول الإعدادات. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereIn('key', [
            'announcement_enabled', 'announcement_text', 'announcement_link', 'announcement_link_label',
        ])->delete();

        Settings::flush();
    }

    public function down(): void
    {
        // مالوش رجوع (الإعداد اتشال من الكود).
    }
};
