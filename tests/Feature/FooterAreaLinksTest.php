<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** الفوتر: المناطق المميّزة بتودّي لصفحة الصيانة في المنطقة لو منشورة، وإلا صفحة المنطقة. */
class FooterAreaLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_featured_areas_link_to_maintenance_pages_with_fallback(): void
    {
        $service = new Service();
        $service->forceFill(['slug' => 'ac-maintenance', 'name_ar' => 'صيانة', 'is_published' => true])->saveQuietly();

        $withPage = new Area();
        $withPage->forceFill(['slug' => 'maadi', 'name_ar' => 'المعادي', 'is_published' => true, 'is_featured' => true, 'featured_order' => 1])->saveQuietly();
        $without = new Area();
        $without->forceFill(['slug' => 'dokki', 'name_ar' => 'الدقي', 'is_published' => true, 'is_featured' => true, 'featured_order' => 2])->saveQuietly();

        $p = new AreaServicePage();
        $p->forceFill(['area_id' => $withPage->id, 'service_id' => $service->id, 'h1' => 'h', 'intro' => 'i',
            'faqs' => [['q' => 'س', 'a' => 'ج']], 'is_published' => true, 'content_status' => 'ready'])->saveQuietly();
        ContentCache::flush();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('href="/areas/maadi/ac-maintenance" class="hover:text-white">المعادي', $html);
        $this->assertStringContainsString('href="/areas/dokki" class="hover:text-white">الدقي', $html);
        $this->assertStringContainsString('كل مناطق الخدمة</a></li>', $html);

        // الصفحة اتلغى نشرها => الكاش بيتمسح والرابط يرجع لصفحة المنطقة.
        $p->forceFill(['is_published' => false])->save();
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('href="/areas/maadi" class="hover:text-white">المعادي', $html);
    }
}
