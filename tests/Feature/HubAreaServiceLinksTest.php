<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** /areas و/services بيربطوا بصفحات (منطقة × خدمة) المنشورة بس. */
class HubAreaServiceLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_hubs_link_only_to_published_area_service_pages(): void
    {
        $service = new Service();
        $service->forceFill(['slug' => 'ac-repair', 'name_ar' => 'إصلاح أعطال التكييف', 'is_published' => true])->saveQuietly();
        $area = new Area();
        $area->forceFill(['slug' => 'maadi', 'name_ar' => 'المعادي', 'is_published' => true, 'is_featured' => true, 'featured_order' => 1])->saveQuietly();
        $other = new Area();
        $other->forceFill(['slug' => 'dokki', 'name_ar' => 'الدقي', 'is_published' => true])->saveQuietly();

        foreach ([[$area, true], [$other, false]] as [$a, $published]) {
            $p = new AreaServicePage();
            $p->forceFill(['area_id' => $a->id, 'service_id' => $service->id, 'h1' => 'h', 'intro' => 'i',
                'faqs' => [['q' => 'س', 'a' => 'ج']], 'is_published' => $published, 'content_status' => 'ready'])->saveQuietly();
        }
        ContentCache::flush();

        $areas = $this->get('/areas')->assertOk()->getContent();
        $this->assertStringContainsString('href="/areas/maadi/ac-repair"', $areas);
        $this->assertStringContainsString('إصلاح أعطال التكييف</a>', $areas);
        $this->assertStringNotContainsString('href="/areas/dokki/ac-repair"', $areas);

        $services = $this->get('/services')->assertOk()->getContent();
        $this->assertStringContainsString('متاحة في:', $services);
        $this->assertStringContainsString('href="/areas/maadi/ac-repair"', $services);
        $this->assertStringNotContainsString('href="/areas/dokki/ac-repair"', $services);
    }
}
