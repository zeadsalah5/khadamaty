<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * لينك «عقود الشركات» في قايمة الفوتر (بتتدار من الداشبورد ← القوايم).
 * بيتضاف في آخر القايمة لو مش موجود. لو قايمة الفوتر فاضية (الموقع بيعرض القايمة الافتراضية من الـ blade)
 * بنحط القايمة الافتراضية الأول، عشان اللينك الجديد مايبقاش هو اللينك الوحيد.
 */
return new class extends Migration
{
    protected const URL = '/corporate-ac-contracts';

    public function up(): void
    {
        $footer = MenuItem::query()->where('location', 'footer');

        if ((clone $footer)->where('url', self::URL)->exists()) {
            return;
        }

        if (! (clone $footer)->exists()) {
            $defaults = [
                ['الخدمات', '/services'], ['المناطق', '/areas'], ['الماركات', '/brands'],
                ['الأسعار', '/prices'], ['مين إحنا', '/about'], ['الأسئلة الشائعة', '/faq'],
                ['شخّص عطلك', '/diagnose'], ['آراء العملاء', '/reviews'], ['اتصل بينا', '/contact'],
                ['اطلب خدمة', '/request-service'],
            ];
            foreach ($defaults as $i => [$label, $url]) {
                MenuItem::create(['location' => 'footer', 'label' => $label, 'url' => $url, 'sort' => $i, 'is_active' => true]);
            }
        }

        MenuItem::create([
            'location'  => 'footer',
            'label'     => 'عقود الشركات',
            'url'       => self::URL,
            'sort'      => (int) MenuItem::query()->where('location', 'footer')->max('sort') + 1,
            'is_active' => true,
        ]);

        Cache::forget('menu.footer');
    }

    public function down(): void
    {
        MenuItem::query()->where('location', 'footer')->where('url', self::URL)->delete();
        Cache::forget('menu.footer');
    }
};
