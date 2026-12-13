<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Image sitemap: الصور المترفوعة بس جوه <image:image>، والـ XML سليم. */
class ImageSitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    protected function images(string $path): array
    {
        $xml = $this->get($path)->assertOk()->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'XML مش سليم: ' . $path);
        $doc->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $doc->registerXPathNamespace('image', 'http://www.google.com/schemas/sitemap-image/1.1');

        return array_map('strval', $doc->xpath('//image:image/image:loc') ?: []);
    }

    public function test_project_cover_and_gallery_are_listed(): void
    {
        Project::create([
            'slug' => 'img-sitemap-test', 'title' => 'مشروع اختبار', 'is_published' => true,
            'cover' => 'cover-x.webp',
            'gallery' => [['image' => 'g-1.webp', 'alt' => null], ['image' => 'g-2.webp', 'alt' => 'x']],
        ]);

        $imgs = $this->images('/sitemap-portfolio.xml');
        foreach (['cover-x.webp', 'g-1.webp', 'g-2.webp'] as $f) {
            $this->assertNotEmpty(array_filter($imgs, fn ($u) => str_ends_with($u, '/images/portfolio/' . $f)), $f);
        }
    }

    public function test_service_without_image_has_no_image_entry_and_with_image_has_one(): void
    {
        $service = Service::query()->published()->firstOrFail();
        $service->update(['image' => null]);
        Cache::flush();
        $this->assertSame([], array_values(array_filter($this->images('/sitemap-services.xml'), fn ($u) => str_contains($u, 'svc-test'))));

        $service->update(['image' => 'svc-test.webp']);
        Cache::flush();
        $imgs = $this->images('/sitemap-services.xml');
        $this->assertNotEmpty(array_filter($imgs, fn ($u) => str_ends_with($u, '/svc-test.webp') && str_starts_with($u, 'http')));
    }
}
