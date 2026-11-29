<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Support\AgencyScrub;
use App\Support\ContentCache;
use Illuminate\Console\Command;

/**
 * يطبّق محتوى صفحات الماركات من database/seeders/data/brands.php.
 *
 * ليه أمر مستقل بدل ContentSeeder: الـ seeder بيعيد كتابة الخدمات والمناطق
 * والمقالات كمان من ملفاتها، فتشغيله على الإنتاج بيمسح أي توسيع اتعمل على
 * المقالات (khadamaty:post-additions) وأي تعديل اتعمل من الداشبورد.
 * الأمر ده بيلمس حقول محتوى الماركات بس.
 *
 * مابيغيّرش: حالة النشر، حقول المراجعة، اللوجو.
 * وبيوقف للماركة لو المحتوى الجديد هيطلّع TODO.
 */
class ApplyBrandContent extends Command
{
    protected $signature = 'khadamaty:brand-content {slugs? : slugs مفصولة بفاصلة (الافتراضي: كل اللي في الملف)}
        {--dry-run : عرض اللي هيتغيّر من غير حفظ}';

    protected $description = 'تحديث محتوى صفحات الماركات من ملف البيانات (من غير لمس باقي المحتوى)';

    /** الحقول اللي الأمر ده مسؤول عنها. */
    protected const FIELDS = [
        'name_ar', 'excerpt', 'intro', 'common_faults', 'maintenance_tips',
        'device_types', 'suitable_services', 'faqs', 'seo_title', 'seo_description',
    ];

    public function handle(): int
    {
        $data = require database_path('seeders/data/brands.php');

        $slugs = $this->argument('slugs')
            ? array_filter(array_map('trim', explode(',', (string) $this->argument('slugs'))))
            : array_keys($data);

        $dry = (bool) $this->option('dry-run');
        $changed = $same = $failed = 0;

        foreach ($slugs as $slug) {
            $fields = $data[$slug] ?? null;
            $brand = Brand::withoutGlobalScopes()->where('slug', $slug)->first();

            if (! $fields || ! $brand) {
                $this->error("«{$slug}»: مفيش بيانات أو الماركة مش موجودة.");
                $failed++;

                continue;
            }

            $new = $this->scrub(array_intersect_key($fields, array_flip(self::FIELDS)));

            $diff = [];
            foreach ($new as $key => $value) {
                if ($brand->{$key} != $value) {
                    $diff[] = $key;
                }
            }

            if (! $diff) {
                $same++;
                $this->line("«{$slug}»: زي ما هو.");

                continue;
            }

            $brand->fill($new);

            if ($brand->hasTodo()) {
                $this->error("«{$slug}»: فيه TODO — ماتحفظش.");
                $failed++;

                continue;
            }

            if ($dry) {
                $this->info("«{$slug}»: هيتغيّر " . implode('، ', $diff));
                $changed++;

                continue;
            }

            $brand->save();
            $changed++;
            $this->info("«{$slug}»: اتغيّر " . implode('، ', $diff));
        }

        if (! $dry) {
            ContentCache::flush();
        }

        $this->newLine();
        $this->line("اتغيّر {$changed} · زي ما هو {$same} · فشل {$failed}");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** نفس تنظيف ContentSeeder: نصوص الماركة والأسئلة بتعدّي على AgencyScrub. */
    private function scrub(array $fields): array
    {
        foreach (['excerpt', 'intro', 'seo_description'] as $key) {
            if (isset($fields[$key])) {
                $fields[$key] = AgencyScrub::text($fields[$key]);
            }
        }

        if (isset($fields['faqs'])) {
            $fields['faqs'] = AgencyScrub::faqs($fields['faqs']);
        }

        return $fields;
    }
}
