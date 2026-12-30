<?php

use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;

/**
 * سنة حقوق النشر في الفوتر بقت من الإعدادات (footer_year). بتتزرع مرة واحدة بـ 2027
 * لو المفتاح مش موجود — لو صاحب الموقع غيّرها من الداشبورد مانلمسهاش.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Setting::query()->where('key', 'footer_year')->exists()) {
            Settings::set('footer_year', 2027, 'company');
        }
    }

    public function down(): void
    {
        Setting::query()->where('key', 'footer_year')->where('value', json_encode(2027))->delete();
        Settings::flush();
    }
};
