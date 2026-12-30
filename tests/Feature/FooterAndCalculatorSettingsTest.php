<?php

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** سنة الفوتر ونصه، ووصف وأسئلة /ac-calculator — كلها من الإعدادات. */
class FooterAndCalculatorSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected const DEFAULT_DESC = 'أدخل أبعاد غرفتك ودرجة تعرّضها للشمس، واعرف قدرة التكييف المناسبة بالحصان تقريباً. أداة مجانية + دليل اختيار. النتيجة تقديرية وبتتأكد بالمعاينة.';

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    protected function faqPages(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_values(array_filter(array_map(fn ($j) => json_decode($j, true), $m[1]),
            fn ($d) => is_array($d) && ($d['@type'] ?? null) === 'FAQPage'));
    }

    public function test_footer_year_is_seeded_and_editable(): void
    {
        $this->assertSame(2027, (int) Settings::get('footer_year'));
        $this->get('/about')->assertOk()->assertSee('© 2027 خدماتي — جميع الحقوق محفوظة.', false);

        Settings::set('footer_year', 2028, 'company');
        Settings::set('footer_copyright', 'خدماتي للتكييفات — كل الحقوق محفوظة', 'company');
        $this->get('/about')->assertSee('© 2028 خدماتي للتكييفات — كل الحقوق محفوظة', false);
        $this->get('/')->assertSee('© 2028 خدماتي للتكييفات', false);
    }

    public function test_empty_footer_year_falls_back_to_current_year(): void
    {
        Settings::set('footer_year', null, 'company');
        $this->get('/about')->assertSee('© ' . now()->year . ' ', false);
    }

    public function test_calculator_description_from_settings_only_on_calculator(): void
    {
        $this->get('/ac-calculator')->assertSee('content="' . self::DEFAULT_DESC . '"', false);

        Settings::set('ac_calc_seo_description', 'وصف تجريبي للحاسبة من الداشبورد', 'calculator');
        $this->get('/ac-calculator')
            ->assertSee('<meta name="description" content="وصف تجريبي للحاسبة من الداشبورد">', false)
            ->assertSee('<meta property="og:description" content="وصف تجريبي للحاسبة من الداشبورد">', false);
        $this->get('/prices')->assertDontSee('وصف تجريبي للحاسبة', false);

        Settings::set('ac_calc_seo_description', '', 'calculator');
        $this->get('/ac-calculator')->assertSee('content="' . self::DEFAULT_DESC . '"', false);
    }

    public function test_calculator_faqs_render_and_join_single_faqpage(): void
    {
        $before = $this->get('/ac-calculator')->assertOk()->assertDontSee('data-ac-calc-faq', false)->getContent();
        $baseCount = count($this->faqPages($before)[0]['mainEntity']);
        $this->assertCount(1, $this->faqPages($before));

        Settings::set('ac_calc_faqs', [['question' => 'الحاسبة بتراعي عدد الشبابيك؟', 'answer' => 'لأ، المعاينة هي اللي بتراعيه.']], 'calculator');
        $html = $this->get('/ac-calculator')->assertSee('data-ac-calc-faq', false)
            ->assertSee('الحاسبة بتراعي عدد الشبابيك؟')->getContent();
        $faq = $this->faqPages($html);
        $this->assertCount(1, $faq);
        $this->assertCount($baseCount + 1, $faq[0]['mainEntity']);
        $this->assertSame('الحاسبة بتراعي عدد الشبابيك؟', end($faq[0]['mainEntity'])['name']);

        Settings::set('ac_calc_faqs', [], 'calculator');
        $after = $this->get('/ac-calculator')->assertDontSee('data-ac-calc-faq', false)->assertDontSee('الحاسبة بتراعي عدد الشبابيك؟')->getContent();
        $this->assertCount($baseCount, $this->faqPages($after)[0]['mainEntity']);
    }
}
