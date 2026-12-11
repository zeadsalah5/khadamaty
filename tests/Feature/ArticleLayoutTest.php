<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * قالب المقال: الفهرس في العمود الضيّق (18rem) والمتن في الواسع — من غير lg:order-last.
 * من غير فهرس مفيش grid خالص. وكارت الرابط التحويلي جوه المتن flex-wrap عشان الزرار مايطلعش بره.
 */
class ArticleLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
        $this->artisan('khadamaty:publish-content', ['type' => 'post', 'key' => 'sharp-ac-error-9-5'])->assertSuccessful();
    }

    public function test_toc_comes_first_in_narrow_column_without_order_swap(): void
    {
        $html = $this->get('/blog/sharp-ac-error-9-5')->assertOk()->getContent();

        $this->assertStringContainsString('lg:grid lg:grid-cols-[18rem_1fr] lg:gap-10', $html);
        $this->assertStringNotContainsString('lg:order-last', $html);
        $this->assertLessThan(
            strpos($html, '<article class="min-w-0 max-w-3xl">'),
            strpos($html, 'aria-label="فهرس المحتويات"')
        );
    }

    public function test_article_without_toc_is_not_squeezed_into_narrow_column(): void
    {
        $post = Post::where('slug', 'sharp-ac-error-9-5')->firstOrFail();
        // متن من غير عناوين H2/H3 => مفيش فهرس.
        DB::table('posts')->where('id', $post->id)->update(['body' => "فقرة واحدة من غير عناوين.\n\nفقرة تانية."]);
        Cache::flush();

        $html = $this->get('/blog/sharp-ac-error-9-5')->assertOk()->getContent();
        $this->assertStringNotContainsString('lg:grid-cols-[18rem_1fr]', $html);
    }

    public function test_inline_cta_card_wraps(): void
    {
        $html = $this->get('/blog/sharp-ac-error-9-5')->assertOk()->getContent();

        if (str_contains($html, 'border-brand/20 bg-brand-50')) {
            $this->assertStringContainsString('flex flex-col flex-wrap sm:flex-row', $html);
        } else {
            $this->markTestSkipped('المقال ده مالوش رابط تحويلي');
        }
    }
}
