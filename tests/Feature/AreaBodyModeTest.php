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

    public function test_body_with_headings_hides_template_sections_and_custom_h1(): void
    {
        $area = $this->area();
        $area->forceFill(['h1' => 'فني تكييف تجريبي', 'intro' => "مقدمة.\n\n## أسئلة شائعة\n\n**سؤال البودي؟** إجابة البودي."])->saveQuietly();
        \App\Support\ContentCache::flush();

        $this->get('/areas/'.$area->slug)->assertOk()
            ->assertSee('فني تكييف تجريبي')
            ->assertSee('سؤال البودي؟')
            ->assertDontSee('مشكلة قالب جاهزة')
            ->assertDontSee('سؤال القالب؟');
    }
}
