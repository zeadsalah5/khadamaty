<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkdownTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_markdown_table_in_service_body_renders_as_table(): void
    {
        $this->seed();
        $svc = Service::query()->published()->firstOrFail();
        $svc->forceFill(['body' => "مقدمة.\n\n| الخدمة | السعر |\n|---|---|\n| صيانة | 450 ج |\n\nفقرة [لينك](/areas)."])->saveQuietly();
        \App\Support\ContentCache::flush();

        $this->get('/services/'.$svc->slug)->assertOk()
            ->assertSee('<table>', false)
            ->assertSee('<td>صيانة</td>', false)
            ->assertSee('href="/areas"', false);
    }

    public function test_table_glued_to_paragraph_still_renders(): void
    {
        $html = \App\Support\ArticleContent::fromMarkdown("الأسعار:
| الخدمة | السعر |
|---|---|
| صيانة | 450 ج |")->html;
        $this->assertStringContainsString('<table>', $html);
    }
}
