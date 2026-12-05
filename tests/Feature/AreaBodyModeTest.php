<?php

namespace Tests\Feature;

use App\Models\Area;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaBodyModeTest extends TestCase
{
    use RefreshDatabase;

    private function area(): Area
    {
        $this->seed();
        $area = Area::withoutGlobalScopes()->firstOrFail();
        $area->forceFill(['is_published' => true, 'published_at' => now()->subDay(),
            'common_problems' => ['مشكلة قالب جاهزة'], 'faqs' => [['q' => 'سؤال القالب؟', 'a' => 'إجابة القالب']]])->saveQuietly();

        return $area;
    }

    public function test_plain_intro_keeps_template_sections_and_renders_links(): void
    {
        $area = $this->area();
        $area->forceFill(['intro' => 'فقرة فيها [صيانة تكييفات](/services/ac-maintenance).'])->saveQuietly();
        \App\Support\ContentCache::flush();

        $this->get('/areas/'.$area->slug)->assertOk()
            ->assertSee('href="/services/ac-maintenance"', false)
            ->assertSee('مشكلة قالب جاهزة')
            ->assertSee('سؤال القالب؟');
    }

    public function test_custom_body_shows_first_and_template_sections_stay(): void
    {
        $area = $this->area();
        $area->forceFill(['h1' => 'فني تكييف تجريبي', 'intro' => "مقدمة.

## أسئلة شائعة

**سؤال البودي؟** إجابة البودي.

## احجز فني

اتصل بينا."])->saveQuietly();
        \App\Support\ContentCache::flush();

        $html = $this->get('/areas/'.$area->slug)->assertOk()
            ->assertSee('فني تكييف تجريبي')
            ->assertSee('سؤال البودي؟')
            ->assertSee('مشكلة قالب جاهزة')
            ->assertSee('سؤال القالب؟')
            ->assertSee('FAQPage', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'احجز فني في '.$area->name_ar), 'دعوة الحجز تتعرض مرة واحدة (زرار الهيرو بس، من غير عنوان فورم الحجز).');

        $this->assertLessThan(strpos($html, 'مشكلة قالب جاهزة'), strpos($html, 'سؤال البودي؟'), 'النص المخصوص لازم ييجي قبل أقسام القالب.');
    }
}
