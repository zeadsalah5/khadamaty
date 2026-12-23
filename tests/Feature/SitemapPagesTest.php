<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** sitemap-pages.xml: صفحات /pages/{slug} المنشورة بس. */
class SitemapPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_pages_are_in_the_sitemap_and_drafts_are_not(): void
    {
        foreach ([['terms', true], ['privacy', true], ['draft-page', false]] as [$slug, $pub]) {
            $p = new Page();
            $p->forceFill(['slug' => $slug, 'title' => $slug, 'body' => 'نص', 'is_published' => $pub])->saveQuietly();
        }
        Cache::flush();

        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<loc>[^<]+/pages/terms</loc>#', $xml);
        $this->assertMatchesRegularExpression('#<loc>[^<]+/pages/privacy</loc>#', $xml);
        $this->assertStringNotContainsString('/pages/draft-page', $xml);

        // الصفحة المنشورة بتفتح، والمسودة 404.
        $this->get('/pages/terms')->assertOk();
        $this->get('/pages/draft-page')->assertNotFound();
    }
}
