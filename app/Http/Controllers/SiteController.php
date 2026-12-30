<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Service;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * صفحات الموقع التعريفية والوظيفية (مش مبنية على موديل محتوى):
 * about / prices / faq / contact / request-service / diagnose / reviews.
 * كل method بتضبط الـ SEO عبر خدمة Seo المركزية وترجّع الـ view.
 */
class SiteController extends Controller
{
    protected function seo(): Seo
    {
        return app(Seo::class);
    }

    /** مسار التصفّح القياسي (الرئيسية + الصفحة الحالية). */
    protected function crumbs(string $label, string $path): array
    {
        return [
            ['label' => 'الرئيسية', 'url' => '/'],
            ['label' => $label, 'url' => $path],
        ];
    }

    public function about(): View
    {
        $this->seo()
            ->title('مين إحنا — خدماتي للتكييفات من ' . (int) site('experience_years', 15) . ' سنة')
            ->description($this->aboutDescription())
            ->canonical('/about')
            ->robots('index,follow');

        return view('pages.about', [
            'breadcrumbs' => $this->crumbs('مين إحنا', '/about'),
        ]);
    }

    /** وصف «مين إحنا» في جوجل: سنين الخبرة + حجم الفريق (من الإعدادات، والعدد الفاضي مابيتذكرش). */
    protected function aboutDescription(): string
    {
        $techs = (int) site('technicians_count');
        $assts = (int) site('assistants_count');
        $team  = $techs > 0 ? '، بفريق ' . $techs . ' فني' . ($assts > 0 ? ' و' . $assts . ' مساعد' : '') : '';

        return 'خدماتي للتكييفات: من ' . (int) site('experience_years', 15) . ' سنة في صيانة وتركيب وإصلاح التكييفات في '
            . site('areas_label') . $team . '. اعرف طريقتنا في الشغل وليه تختارنا.';
    }

    public function prices(): View
    {
        $this->seo()
            ->title('الأسعار والباقات — صيانة وتركيب تكييفات')
            ->description('باقات وأسعار واضحة لصيانة وغسيل وشحن فريون وتركيب التكييفات في ' . site('areas_label') . '، مكتوبة قبل ما الفني يبدأ. السعر النهائي بيتأكد وقت المعاينة، والدفع بعد الشغل.')
            ->canonical('/prices')
            ->robots('index,follow');

        // أسعار الخدمات من الداشبورد: المنشورة اللي سعرها معبّى فعلاً (من غير TODO).
        $priceRows = Service::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get(['slug', 'name_ar', 'price_note', 'duration_note'])
            ->filter(fn (Service $s) => public_note($s->price_note) !== null)
            ->values();

        return view('pages.prices', [
            'priceRows'   => $priceRows,
            'breadcrumbs' => $this->crumbs('الأسعار', '/prices'),
        ]);
    }

    public function faq(): View
    {
        $this->seo()
            ->title('الأسئلة الشائعة — المواعيد والدفع والضمان')
            ->description('إجابات على أكتر الأسئلة المتكررة عن صيانة وتركيب التكييفات: الأسعار، مواعيد الوصول، الدفع بعد الشغل، الضمان، والماركات اللي بنصلّحها في ' . site('areas_label') . '.')
            ->canonical('/faq')
            ->robots('index,follow');

        return view('pages.faq', [
            'faqs'        => \App\Support\Catalog::faqs(),
            'breadcrumbs' => $this->crumbs('الأسئلة الشائعة', '/faq'),
        ]);
    }

    public function contact(): View
    {
        $this->seo()
            ->title('اتصل بينا — احجز أو اسأل عن خدمتك')
            ->description('كلّمنا على ' . site('phone') . ' أو على واتساب، أو ابعتلنا طلب خدمة من الموقع وهنرجعلك نأكد المعاد. بنخدم ' . site('areas_label') . '، والسعر قبل الشغل والدفع بعد ما الشغل يخلص.')
            ->canonical('/contact')
            ->robots('index,follow');

        return view('pages.contact', [
            'breadcrumbs' => $this->crumbs('اتصل بينا', '/contact'),
        ]);
    }

    public function requestService(Request $request): View
    {
        // اختيار الخدمة مبدئياً لو جت في الكويري (?service=...) ومطابقة للقايمة.
        $preselect = $request->query('service');
        if (! in_array($preselect, (array) site('booking_services', []), true)) {
            $preselect = null;
        }

        $this->seo()
            ->title('اطلب خدمة — احجز فني تكييفات')
            ->description('املأ فورم الطلب: اختار الخدمة ونوع التكييف والمنطقة والوقت المناسب، وهنتواصل معاك نأكد المعاد. الدفع بعد الشغل.')
            ->canonical('/request-service')
            ->robots('index,follow');

        return view('pages.request-service', [
            'preselect'   => $preselect,
            'breadcrumbs' => $this->crumbs('اطلب خدمة', '/request-service'),
        ]);
    }

    public function diagnose(): View
    {
        $this->seo()
            ->title('شخّص عطل التكييف — خطوة بخطوة')
            ->description('مش عارف عطل التكييف فين؟ اختار اللي بيحصل (مش بيبرّد، صوت عالي، بيفصل لوحده، ريحة وحشة) وهنقولك الأسباب المحتملة والخدمة المناسبة، وتقدر تحجز فني على طول.')
            ->canonical('/diagnose')
            ->robots('index,follow');

        return view('pages.diagnose', [
            'breadcrumbs' => $this->crumbs('تشخيص عطل', '/diagnose'),
        ]);
    }

    /** حاسبة قدرة التكييف المناسب للغرفة (أداة تفاعلية + دليل) — النتيجة تقديرية. */
    public function acCalculator(): View
    {
        $this->seo()
            ->title('حاسبة قدرة التكييف المناسب للغرفة (بالحصان)')
            ->description(trim((string) site('ac_calc_seo_description')) ?: 'أدخل أبعاد غرفتك ودرجة تعرّضها للشمس، واعرف قدرة التكييف المناسبة بالحصان تقريباً. أداة مجانية + دليل اختيار. النتيجة تقديرية وبتتأكد بالمعاينة.')
            ->canonical('/ac-calculator')
            ->robots('index,follow');

        // أسئلة شائعة للصفحة (تتعرض + schema).
        $faqs = [
            ['q' => 'إزاي بحسب قدرة التكييف المناسبة للغرفة؟', 'a' => 'بتحسب مساحة الغرفة (الطول × العرض)، وتضربها في معامل حِمل حراري يراعي ارتفاع السقف وتعرّض الغرفة للشمس وعدد الأفراد، فيطلع لك الحمل التقريبي بالـ BTU، وبعدها بيتحوّل لأقرب قدرة بالحصان. الحاسبة بتعمل ده تلقائياً، والمعاينة الفنية بتأكّد الرقم.'],
            ['q' => 'كام حصان يكفي غرفة 20 متر؟', 'a' => 'كتقدير مبدئي، غرفة حوالي 20 متر مربع بسقف وتعرّض عاديين بتحتاج قريب من 2.25 حصان. لكن التعرّض للشمس وارتفاع السقف وعدد الأفراد ممكن يرفعوا الاحتياج — عشان كده الرقم تقديري والمعاينة بتحسمه.'],
            ['q' => 'هل اختيار مكيف أكبر من اللازم أحسن؟', 'a' => 'لأ. المكيف الأكبر من اللازم بيبرّد بسرعة ويفصل كتير، فبيصرف كهربا أكتر ومبيسحبش الرطوبة كويس. والأصغر من اللازم بيفضل شغّال من غير ما يبرّد. الأنسب هو القدرة المطابقة لحجم الغرفة وظروفها.'],
            ['q' => 'النتيجة دي نهائية؟', 'a' => 'لأ، النتيجة تقديرية بتساعدك تختار الأقرب. عوامل زي جودة العزل، عدد وحجم النوافذ، واتجاه الغرفة بتأثر كمان — فبننصح بمعاينة فنية قبل الشراء أو التركيب.'],
        ];

        return view('pages.ac-calculator', [
            'breadcrumbs' => $this->crumbs('حاسبة قدرة التكييف', '/ac-calculator'),
            'faqs' => $faqs,
            // المقاسات والمعامل من الداشبورد/الكونفيج — نفس المصدر للحاسبة (JS) وجدول الدليل.
            'calc' => \App\Support\AcCalculator::data(),
        ]);
    }

    /**
     * صفحة الضمان — مسودة noindex دايماً، محتواها من إعدادات الضمان.
     * (من غير schema للضمان حسب القرار.)
     */
    public function warranty(): View
    {
        $this->seo()
            ->title('الضمان على الخدمة')
            ->description($this->warrantyDescription())
            ->canonical('/warranty')
            // بتتفهرس بس لما «نطاق الضمان» و«استثناءات الضمان» يكونوا متملّيين من الإعدادات؛ غير كده مسودة noindex.
            ->robots(\App\Support\Site::hasWarrantyPage() ? 'index,follow' : 'noindex,follow');

        return view('pages.warranty', [
            'breadcrumbs' => $this->crumbs('الضمان', '/warranty'),
        ]);
    }

    /**
     * صفحة عقود الشركات — المحتوى والأسعار من «الإعدادات ← صفحة عقود الشركات».
     * الحاسبة بتظهر بس لما يبقى فيه أسعار (CorporateContracts::ready())، وغير كده فورم طلب العرض بس.
     */
    public function corporate(): View
    {
        $this->seo()
            ->title((string) site('corp_seo_title'))
            ->description((string) site('corp_seo_description'))
            ->canonical('/corporate-ac-contracts')
            ->robots('index,follow');

        return view('pages.corporate', [
            'breadcrumbs' => $this->crumbs('عقود الشركات', '/corporate-ac-contracts'),
            'calcReady'   => \App\Support\CorporateContracts::ready(),
        ]);
    }

    /** وصف صفحة الضمان: المدة من الإعدادات (warranty_months)، والباقي عام من غير وعود جديدة. */
    protected function warrantyDescription(): string
    {
        $months = (int) site('warranty_months');
        $lead   = $months > 0
            ? 'ضمان ' . $months . ' شهور على الإصلاح وقطع الغيار اللي بنركّبها في خدمات صيانة وتركيب التكييفات. '
            : 'الضمان على خدمات صيانة وتركيب التكييفات. ';

        return $lead . 'اعرف الضمان بيغطي إيه ومابيغطيش إيه، وإزاي تطلبه لو حصلت مشكلة بعد الشغل.';
    }

    public function reviews(): View
    {
        $reviews = Review::query()->approved()->latest()->get();

        // فاضي => noindex,follow ومش بيدخل السايت ماب (متضافش في SitemapController).
        $this->seo()
            ->title('آراء العملاء — تجارب حقيقية')
            ->description('آراء وتقييمات عملائنا عن خدمات صيانة وتركيب التكييفات.')
            ->canonical('/reviews')
            ->robots($reviews->isEmpty() ? 'noindex,follow' : 'index,follow');

        return view('pages.reviews', [
            'reviews'     => $reviews,
            'breadcrumbs' => $this->crumbs('آراء العملاء', '/reviews'),
        ]);
    }
}
