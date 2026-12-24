<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Post;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Support\LlmsTextFormatter as F;
use App\Support\Seo;
use App\Support\Site;
use Illuminate\Http\Response;

/**
 * /llms.txt (رشيق: أهم الصفحات) و /llms-full.txt (كل المحتوى المنشور + الأسئلة والأسعار الإرشادية)
 * حسب معيار llmstxt.org. بيتولّدوا من المحتوى المنشور فبيفضلوا متحدّثين تلقائياً.
 * التنسيق كله عبر LlmsTextFormatter: مفيش قصّ وسط كلمة، سطر واحد لكل وصف، ومفيش URL متكرر.
 */
class LlmsTxtController extends Controller
{
    protected string $base;

    protected F $f;

    public function __invoke(): Response
    {
        return $this->respond($this->build(false));
    }

    public function full(): Response
    {
        return $this->respond($this->build(true));
    }

    protected function respond(string $body): Response
    {
        return response($body, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('X-Robots-Tag', 'noindex');
    }

    protected function build(bool $full): string
    {
        $this->base = rtrim(app(Seo::class)->baseUrl(), '/');
        $this->f = new F();
        $L = [];

        // ============ العنوان والمقدمة (عربي + إنجليزي) ============
        $L[] = '# خدماتي للتكييفات (Khadamaty AC)';
        $L[] = '';
        $L[] = '> شركة خدماتي للتكييفات شركة مصرية متخصصة في صيانة وإصلاح وتركيب وفك ونقل وغسيل وتنظيف التكييفات وشحن الفريون وتأسيس مواسير التكييف في القاهرة الكبرى والساحل الشمالي. الزيارة في نفس اليوم، والكشف وتحديد التكلفة بشفافية قبل البدء، والدفع بعد انتهاء الشغل وتجربة التبريد، مع ضمان على الصيانة وقطع الغيار.';
        $L[] = '';
        $L[] = '> Khadamaty AC (خدماتي للتكييفات) is an Egyptian air conditioning service company specializing in same-day AC maintenance, repair, deep machine washing, Freon gas refill, installation, relocation, and copper piping across Greater Cairo and the North Coast. Available 24/7 with upfront diagnosis before work, payment only after completion and cooling verification, and warranty on service and spare parts.';
        $L[] = '';
        $L[] = 'أسماء الشركة: شركة خدماتي للتكييفات، شركة خدماتي لخدمات التكييف، شركة خدماتي للتكيف، Khadamaty AC — كلها نفس الشركة، والموقع الرسمي ' . $this->base . '.';
        $L[] = '';

        // ============ بيانات التواصل (من الإعدادات — الحقيقية بس) ============
        $phone = Site::phoneDisplay();
        $tel = Site::phoneTel();
        $facts = array_filter([
            'آخر تحديث (Last updated): ' . $this->lastUpdated(),
            $phone ? 'التليفون: ' . $phone . ($tel && $tel !== $phone ? ' (' . $tel . ')' : '') : null,
            Site::whatsappNumber() ? 'واتساب: https://wa.me/' . Site::whatsappNumber() : null,
            filled(site('working_hours')) ? 'مواعيد العمل: ' . F::clean(site('working_hours')) : null,
            filled(site('areas_label')) ? 'نطاق الخدمة: ' . F::clean(site('areas_label')) . ' والساحل الشمالي' : null,
            'الحجز: اتصال أو واتساب أو فورم الحجز ' . $this->base . '/request-service',
            // في أول الملف مش في Optional (بعض الـ parsers بتتخطّى Optional).
            $full ? null : 'النسخة الكاملة (كل الصفحات والأسئلة): ' . $this->base . '/llms-full.txt',
        ]);
        $L[] = '## معلومات أساسية';
        foreach ($facts as $fact) {
            $L[] = '- ' . $fact;
        }
        $L[] = '';

        // ============ الخدمات ============
        $services = Service::query()->published()->orderBy('name_ar')->get();
        $this->section($L, 'الخدمات', $services->map(fn ($s) => [
            $s->name_ar, '/services/' . $s->slug, $s->excerpt ?: $s->seo_description,
        ]), $full ? 400 : 240);

        // ============ مناطق الخدمة ============
        $this->section($L, 'مناطق الخدمة', Area::query()->published()->orderBy('name_ar')->get()->map(fn ($a) => [
            $a->h1 ?: ('خدمات التكييف في ' . $a->name_ar), '/areas/' . $a->slug, $a->excerpt ?: $a->seo_description,
        ]), $full ? 400 : 240);

        // ============ الماركات ============
        $this->section($L, 'الماركات', Brand::query()->published()->orderBy('name_ar')->get()->map(fn ($b) => [
            $b->h1 ?: ('صيانة تكييفات ' . $b->name_ar), '/brands/' . $b->slug, $b->excerpt ?: $b->seo_description,
        ]), $full ? 400 : 240);

        // ============ الأسعار والضمان والأدوات ============
        $info = [
            ['الأسعار والباقات', '/prices', 'أسعار إرشادية لخدمات الصيانة والتركيب والشحن والتأسيس، والسعر النهائي بيتأكد بعد المعاينة وقبل أي شغل.'],
        ];
        if (Site::hasWarrantyPage()) {
            $info[] = ['الضمان على الخدمة', '/warranty', site('warranty_scope')];
        }
        $info[] = ['حاسبة قدرة التكييف المناسب للغرفة', '/ac-calculator', 'أداة مجانية بتحسب القدرة بالحصان حسب مساحة الغرفة وارتفاع السقف والتعرّض للشمس.'];
        $info[] = ['عقود صيانة تكييفات للشركات', '/corporate-ac-contracts', (string) site('corp_seo_description')];
        $info[] = ['شخّص عطل التكييف', '/diagnose', 'أداة بتساعدك تعرف سبب مشكلة التكييف (مابيبرّدش، بينقّط مياه، صوت عالي) قبل ما تكلّم فني.'];
        $this->section($L, 'الأسعار والضمان والأدوات', collect($info));
        $this->guidePrices($L, $full);

        // ============ عن الشركة ============
        $about = [
            ['مين إحنا', '/about', 'نبذة عن شركة خدماتي للتكييفات وطريقة شغلها ومناطق الخدمة.'],
            ['الأسئلة الشائعة', '/faq', 'إجابات عن مواعيد الزيارة والأسعار والضمان وطرق الدفع.'],
            ['أعمالنا', '/portfolio', 'صور ونماذج حقيقية من شغل التركيب والتأسيس والصيانة.'],
            ['اتصل بينا', '/contact', null],
        ];
        if (Review::query()->approved()->exists()) {
            $about[] = ['آراء العملاء', '/reviews', 'تقييمات حقيقية من عملاء، بتتراجع قبل النشر.'];
        }
        $this->section($L, 'عن الشركة', collect($about));

        $this->quickQa($L);

        if ($full) {
            $this->fullExtras($L);
        } else {
            // ============ Optional (حسب المعيار: محتوى ثانوي) ============
            $posts = Post::query()->published()->latest('published_at')->take(20)->get();
            $this->section($L, 'Optional', $posts->map(fn ($p) => [
                $p->title_ar, '/blog/' . $p->slug, $p->excerpt ?: $p->seo_description,
            ]));
        }

        return rtrim(implode("\n", $L)) . "\n";
    }

    /** محتوى النسخة الكاملة: كل المقالات، صفحات (منطقة/ماركة × خدمة)، الأعمال، الأسئلة، الأسعار الإرشادية. */
    protected function fullExtras(array &$L): void
    {
        // المقالات بالتصنيف
        $posts = Post::query()->published()->with('category')->latest('published_at')->get();
        foreach ($posts->groupBy(fn ($p) => $p->category?->name_ar ?: 'مقالات') as $cat => $group) {
            $this->section($L, 'المدونة — ' . $cat, $group->map(fn ($p) => [
                $p->title_ar, '/blog/' . $p->slug, $p->excerpt ?: $p->seo_description,
            ]), 400);
        }

        // صفحات (منطقة × خدمة) المنشورة اللي منطقتها وخدمتها منشورين
        $areaPages = AreaServicePage::query()->published()->with(['area', 'service'])->get()
            ->filter(fn ($p) => $p->area?->is_published && $p->service?->is_published)
            ->sortBy(fn ($p) => $p->area->name_ar . ' ' . $p->service->name_ar);
        $this->section($L, 'خدمات حسب المنطقة', $areaPages->map(fn ($p) => [
            $p->h1 ?: ($p->service->name_ar . ' في ' . $p->area->name_ar),
            '/areas/' . $p->area->slug . '/' . $p->service->slug,
            $p->seo_description,
        ]), 300);

        // صفحات (ماركة × خدمة)
        $brandPages = BrandServicePage::query()->published()->with(['brand', 'service'])->get()
            ->filter(fn ($p) => $p->brand?->is_published && $p->service?->is_published)
            ->sortBy(fn ($p) => $p->brand->name_ar . ' ' . $p->service->name_ar);
        $this->section($L, 'خدمات حسب الماركة', $brandPages->map(fn ($p) => [
            $p->h1 ?: ($p->service->name_ar . ' ' . $p->brand->name_ar),
            '/brands/' . $p->brand->slug . '/' . $p->service->slug,
            $p->seo_description,
        ]), 300);

        // الأعمال
        $this->section($L, 'نماذج من أعمالنا', Project::query()->published()->orderBy('position')->get()->map(fn ($p) => [
            $p->title, '/portfolio/' . $p->slug, $p->summary,
        ]), 300);

        // الأسئلة الشائعة (سؤال وإجابة كاملة)
        $faqs = \App\Support\Catalog::faqs();
        if (! empty($faqs)) {
            $L[] = '## الأسئلة الشائعة';
            foreach ($faqs as $faq) {
                $q = F::clean($faq['q'] ?? '');
                $a = F::clean($faq['a'] ?? '');
                if ($q !== '' && $a !== '') {
                    $L[] = '- ' . $q . ' ' . $a;
                }
            }
            $L[] = '';
        }
    }

    /** تاريخ آخر تعديل في المحتوى المنشور (خدمات/مناطق/ماركات/مقالات/إعدادات) — توقيت القاهرة. */
    protected function lastUpdated(): string
    {
        $latest = collect([
            Service::query()->published()->max('updated_at'),
            Area::query()->published()->max('updated_at'),
            Brand::query()->published()->max('updated_at'),
            Post::query()->published()->max('updated_at'),
            \App\Models\Setting::query()->max('updated_at'),
        ])->filter()->max();

        return \Illuminate\Support\Carbon::parse($latest ?: now())->timezone('Africa/Cairo')->format('Y-m-d');
    }

    /**
     * أسعار استرشادية تحت «الأسعار والضمان والأدوات»: من ملاحظة السعر الظاهرة في /prices بالظبط
     * (وحدة القياس جوه النص نفسه: للتكييف الواحد / لتكييفين / للمتر الطولي…). مفيش أرقام بتتألّف.
     * llms.txt: أهم 8 خدمات بملخّص، llms-full.txt: كل الخدمات بالنص كامل.
     */
    protected function guidePrices(array &$L, bool $full): void
    {
        $order = ['ac-cleaning', 'ac-maintenance', 'split-ac-maintenance', 'ac-installation', 'ac-relocation',
            'ac-gas-refill', 'ac-piping-installation', 'ac-repair', 'ac-leak-repair', 'central-ac-maintenance'];

        $rows = Service::query()->published()->get()
            ->filter(fn ($s) => public_note($s->price_note) !== null && price_from_note($s->price_note) !== null)
            ->sortBy(fn ($s) => ($i = array_search($s->slug, $order, true)) === false ? 99 : $i)
            ->take($full ? 50 : 8);

        if ($rows->isEmpty()) {
            return;
        }

        $L[] = '### أسعار استرشادية (ج.م — السعر النهائي بعد المعاينة وقبل أي شغل)';
        foreach ($rows as $s) {
            $L[] = '- ' . F::anchor($s->name_ar) . ': ' . F::summary(public_note($s->price_note), $full ? 600 : 200);
        }
        $L[] = '';
    }

    /** أسئلة سريعة (4 عربي + 2 إنجليزي) قبل Optional — الإجابات من محتوى الموقع الحقيقي. */
    protected function quickQa(array &$L): void
    {
        $priceService = Service::query()->published()->whereIn('slug', ['ac-cleaning', 'ac-maintenance'])->get()
            ->first(fn ($s) => public_note($s->price_note) !== null);
        $priceText = $priceService ? F::summary(public_note($priceService->price_note), 160) : null;
        $minPrice = $priceService ? price_from_note($priceService->price_note) : null;

        $ec = Post::query()->published()->where('slug', 'carrier-ec-error-code')->first();
        $areas = collect(\App\Models\Area::featuredList())->pluck('name')->implode('، ');
        $label = F::clean(site('areas_label')) ?: 'القاهرة الكبرى';

        $qa = array_filter([
            $priceText ? ['بكام صيانة وغسيل التكييف؟', $priceText . ' التفاصيل: ' . $this->base . '/prices'] : null,
            ['هل الدفع قبل ولا بعد الشغل؟', 'الدفع بعد ما الشغل يخلص وتجرّب التبريد بنفسك، والفني بيقولك المطلوب وتكلفته قبل ما يبدأ.'],
            $ec ? ['يعني إيه كود EC في التكييف؟', F::summary($ec->excerpt ?: $ec->seo_description, 200) . ' ' . $this->base . '/blog/' . $ec->slug] : null,
            ['بتغطّوا أنهي مناطق؟', $label . ' والساحل الشمالي' . ($areas !== '' ? '، ومنها ' . $areas : '') . '. كل المناطق: ' . $this->base . '/areas'],
            $minPrice ? ['How much does AC maintenance cost in Cairo?', 'AC maintenance with machine washing starts from ' . (int) $minPrice . ' EGP per unit; the final price is confirmed on site before any work. Details: ' . $this->base . '/prices'] : null,
            ['Do I pay before or after the service?', 'You pay only after the work is done and you have checked the cooling yourself; the technician explains the needed work and its cost before starting.'],
        ]);

        $L[] = '## أسئلة سريعة / Quick Q&A';
        foreach ($qa as [$q, $a]) {
            $L[] = '- ' . $q . ' ' . $a;
        }
        $L[] = '';
    }

    /** قسم ## بعناصر [عنوان, مسار, وصف]؛ العناصر المتكررة بتتشال، والقسم الفاضي مابيتكتبش. */
    protected function section(array &$L, string $title, $items, int $max = 240): void
    {
        $lines = [];
        foreach ($items as [$name, $path, $desc]) {
            $line = $this->f->item($name, $this->base . $path, $desc, $max);
            if ($line !== null) {
                $lines[] = $line;
            }
        }
        if ($lines === []) {
            return;
        }
        $L[] = '## ' . $title;
        array_push($L, ...$lines);
        $L[] = '';
    }
}
