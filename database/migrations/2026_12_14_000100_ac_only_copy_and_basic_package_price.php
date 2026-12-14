<?php

use App\Models\Package;
use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;

/**
 * تعديل محتوى (طلب صاحب الموقع 2026-12-14):
 * - الموقع تكييفات بس: شيل «الأجهزة المنزلية» من نص «مين إحنا» في الرئيسية،
 *   وشيل الثلاجة/الغسالة/«جهاز منزلي تاني» من أنواع الأجهزة في فورم «اطلب خدمة».
 * - الباقة الأساسية 450 بدل 550 (عشان تطابق سعر الصيانة).
 *
 * كل تعديل بيتعمل بس لو القيمة لسه زي ما هي، فمابيدوسش على أي تعديل اتعمل من الداشبورد.
 */
return new class extends Migration
{
    public function up(): void
    {
        $about = Settings::get('about_home');
        if (is_array($about) && isset($about['body']) && str_contains($about['body'], 'والأجهزة المنزلية')) {
            $about['body'] = str_replace(
                'صيانة وتركيب وإصلاح التكييفات والأجهزة المنزلية',
                'صيانة وغسيل وتركيب وإصلاح التكييفات',
                $about['body']
            );
            Settings::set('about_home', $about, 'home');
        }

        $appliances = Settings::get('booking_appliances');
        if (is_array($appliances)) {
            $kept = array_values(array_diff($appliances, ['ثلاجة', 'غسالة', 'جهاز منزلي تاني']));
            if ($kept !== $appliances) {
                if (! in_array('نوع تاني', $kept, true)) {
                    $kept[] = 'نوع تاني';
                }
                Settings::set('booking_appliances', $kept, 'booking');
            }
        }

        Package::query()
            ->where('name', 'الباقة الأساسية')
            ->whereIn('price', ['550', '٥٥٠'])
            ->each(fn (Package $p) => $p->update(['price' => '450']));

        Settings::flush();
    }

    public function down(): void
    {
        // تعديل محتوى — مالوش رجوع آلي (يتعدّل من الداشبورد لو لزم).
    }
};
