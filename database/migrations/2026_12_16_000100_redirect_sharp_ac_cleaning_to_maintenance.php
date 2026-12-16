<?php

use App\Models\Redirect;
use Illuminate\Database\Migrations\Migration;

/**
 * صفحة «غسيل تكييف شارب» بتتدمج في «صيانة تكييف شارب»: تحويل 301 من /admin/redirects
 * (نفس مكان باقي التحويلات). لو التحويل موجود من الداشبورد مابنغيّروش.
 */
return new class extends Migration
{
    public function up(): void
    {
        Redirect::query()->firstOrCreate(
            ['from' => 'brands/sharp/ac-cleaning'],
            ['to' => '/brands/sharp/ac-maintenance', 'status' => 301, 'is_active' => true],
        ); // الحفظ بيمسح كاش redirects.map عبر الـ observers
    }

    public function down(): void
    {
        Redirect::query()->where('from', 'brands/sharp/ac-cleaning')
            ->where('to', '/brands/sharp/ac-maintenance')->delete();
    }
};
