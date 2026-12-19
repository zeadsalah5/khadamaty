<?php

namespace Tests\Feature;

use App\Models\AreaServicePage;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** صفحة الخدمة: أزرار «بنغطي منطقتك؟» بتودّي لصفحة (المنطقة × الخدمة) لو منشورة، وإلا لصفحة المنطقة. */
class ServiceAreaLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_area_chips_link_to_published_area_service_pages_and_fall_back_to_the_area(): void
    {
        $this->seed();

        $area = \App\Models\Area::query()->whereIn('name_ar', (array) site('areas', []))->firstOrFail();
        $area->forceFill(['is_published' => true])->saveQuietly();
        $service = Service::query()->firstOrFail();
        $service->forceFill(['is_published' => true])->saveQuietly();
        Service::query()->whereKeyNot($service->id)->limit(1)->update(['is_published' => true]);

        $page = AreaServicePage::query()->create([
            'area_id' => $area->id, 'service_id' => $service->id,
            'h1' => 'عنوان', 'intro' => 'مقدمة', 'faqs' => [['q' => 'س', 'a' => 'ج']],
        ]);
        $page->forceFill(['is_published' => true, 'content_status' => 'ready'])->saveQuietly();
        $page->load(['area', 'service']);

        $service = $page->service;
        $html = $this->get('/services/' . $service->slug)->assertOk()->getContent();
        $this->assertStringContainsString('href="/areas/' . $page->area->slug . '/' . $service->slug . '"', $html);

        // نفس المنطقة في خدمة تانية مالهاش صفحة منشورة => صفحة المنطقة.
        $other = Service::query()->published()->whereKeyNot($service->id)->get()
            ->first(fn ($s) => ! AreaServicePage::query()->published()
                ->where('service_id', $s->id)->where('area_id', $page->area_id)->exists());
        if ($other) {
            $html = $this->get('/services/' . $other->slug)->assertOk()->getContent();
            $this->assertStringContainsString('href="/areas/' . $page->area->slug . '"', $html);
            $this->assertStringNotContainsString('href="/areas/' . $page->area->slug . '/' . $other->slug . '"', $html);
        }

        // صفحة (منطقة × خدمة) اتلغى نشرها => الزرار يرجع لصفحة المنطقة.
        $page->forceFill(['is_published' => false])->save();
        $html = $this->get('/services/' . $service->slug)->getContent();
        $this->assertStringNotContainsString('href="/areas/' . $page->area->slug . '/' . $service->slug . '"', $html);
        $this->assertStringContainsString('href="/areas/' . $page->area->slug . '"', $html);
    }
}
