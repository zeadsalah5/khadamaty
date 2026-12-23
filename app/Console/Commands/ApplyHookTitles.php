<?php

namespace App\Console\Commands;

use App\Models\AreaServicePage;
use App\Models\BrandServicePage;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Console\Command;

/**
 * عناوين «الكلمة | سؤال | وعد» وأوصاف بأسئلة (طلب صاحب الموقع 2026-12-02):
 * الكلمة اللي الناس بتبحث بيها (خدمة + منطقة/ماركة) دايماً في أول العنوان عشان الترتيب،
 * وبعدها سؤال عن المشكلة ووعد «في نفس اليوم». العنوان ≤ 60 حرف (بيتشال جزء لو طويل).
 */
class ApplyHookTitles extends Command
{
    protected $signature = 'khadamaty:hook-titles {--dry : عرض بس من غير حفظ}';

    protected $description = 'عناوين وأوصاف تحفيزية لصفحات الخدمات و(منطقة × خدمة) و(ماركة × خدمة)';

    /** slug => [الكلمة, السؤال, الوعد, أسئلة الوصف] */
    public const TEMPLATES = [
        'ac-maintenance' => ['صيانة تكييفات', 'تكييفك محتاج صيانة؟', 'فني في نفس اليوم', 'تكييفك بينقّط أو ريحته وحشة أو تبريده ضعف؟'],
        'split-ac-maintenance' => ['صيانة تكييف سبليت', 'تكييفك محتاج صيانة؟', 'فني في نفس اليوم', 'السبليت بينقّط أو تبريده ضعف؟'],
        'ac-cleaning' => ['غسيل تكييفات', 'ريحته وحشة؟', 'فني في نفس اليوم', 'ريحة وحشة مع الهوا أو تراب على الفلتر؟'],
        'ac-repair' => ['فني تكييف', 'مش بيبرّد؟', 'يوصلك في نفس اليوم', 'التكييف مش بيبرّد أو بيفصل لوحده أو طالع كود؟'],
        'ac-installation' => ['تركيب تكييفات', 'اشتريت تكييف جديد؟', 'زيارة في نفس اليوم', 'اشتريت تكييف جديد ومحتاج تركيب صح؟'],
        'ac-piping-installation' => ['تأسيس مواسير التكييف', 'قبل التشطيب؟', 'ضمان مدى الحياة', 'بتشطّب شقتك ومحتاج تأسيس تكييف صح؟'],
        'ac-gas-refill' => ['شحن فريون التكييف', 'التبريد ضعف؟', 'نكشف التسريب الأول', 'التبريد ضعف أو فيه تلج على المواسير؟'],
        'ac-leak-repair' => ['إصلاح تسريب التكييف', 'بينقّط مية؟', 'فني في نفس اليوم', 'التكييف بينقّط مية أو الغاز بيخلص بسرعة؟'],
        'ac-relocation' => ['فك ونقل تكييف', 'بتعزّل؟', 'من غير ضياع الغاز', 'بتنقل شقة ومحتاج تفك التكييف من غير ما الغاز يضيع؟'],
        'central-ac-maintenance' => ['صيانة تكييف مركزي', 'التبريد مش متساوي؟', 'فني في نفس اليوم', 'التكييف المركزي أو الكونسيلد تبريده ضعف أو بينقّط؟'],
    ];

    public function handle(): int
    {
        $n = 0;
        $svcSlugs = Service::withoutGlobalScopes()->pluck('slug', 'id');

        foreach (AreaServicePage::withoutGlobalScopes()->with('area')->get() as $p) {
            $slug = $svcSlugs[$p->service_id] ?? null;
            if (! $slug || ! isset(self::TEMPLATES[$slug]) || ! $p->area) {
                continue;
            }
            $n += $this->save($p, ...$this->build($slug, $p->area->name_ar));
        }

        foreach (BrandServicePage::withoutGlobalScopes()->with('brand')->get() as $p) {
            $slug = $svcSlugs[$p->service_id] ?? null;
            if (! $slug || ! isset(self::TEMPLATES[$slug]) || ! $p->brand) {
                continue;
            }
            $n += $this->save($p, ...$this->build($slug, $p->brand->name_ar));
        }

        foreach (Service::withoutGlobalScopes()->get() as $s) {
            if (isset(self::TEMPLATES[$s->slug])) {
                $n += $this->save($s, ...$this->build($s->slug, null));
            }
        }

        ContentCache::flush();
        $this->info("اتحدّث {$n}");

        return self::SUCCESS;
    }

    /** @return array{0:string,1:string} */
    public static function build(string $slug, ?string $place): array
    {
        [$kw, $q, $promise, $descQ] = self::TEMPLATES[$slug];
        $key = trim($kw . ' ' . ($place ?? ''));

        $title = "{$key} | {$q} | {$promise}";
        if (mb_strlen($title) > 60) {
            $title = "{$key} | {$q} | نفس اليوم"; // وعد أقصر، والسؤال يفضل
        }
        if (mb_strlen($title) > 60) {
            $title = "{$key} | {$promise}";
        }
        if (mb_strlen($title) > 60) {
            $title = $key;
        }

        $where = $place ? " في {$place}" : '';
        $desc = "{$descQ} فني خدماتي يوصلك{$where} في نفس اليوم، يكشف ويقولك السبب والتكلفة قبل الشغل، والدفع بعد ما الجهاز يشتغل أو الخدمة تتم. اتصل الآن.";
        if (mb_strlen($desc) > 160) {
            $desc = "{$descQ} فني يوصلك{$where} في نفس اليوم، والتكلفة قبل الشغل والدفع بعد ما الجهاز يشتغل أو الخدمة تتم. اتصل الآن.";
        }

        return [$title, mb_substr($desc, 0, 160)];
    }

    private function save($model, string $title, string $desc): int
    {
        if ($this->option('dry')) {
            $this->line($title . ' || ' . mb_strlen($desc));

            return 0;
        }
        $model->forceFill(['seo_title' => $title, 'seo_description' => $desc])->saveQuietly();

        return 1;
    }
}
