<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Service;
use App\Support\ServiceAreaLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** سطر روابط المناطق في محتوى الخدمة بيتكمّل بكل صفحات (منطقة × خدمة) المنشورة. */
class ServiceAreaLinksRefreshTest extends TestCase
{
    use RefreshDatabase;

    private function area(string $slug, string $name): Area
    {
        $a = new Area();
        $a->forceFill(['slug' => $slug, 'name_ar' => $name, 'is_published' => true])->saveQuietly();

        return $a;
    }

    private function page(Area $area, Service $service, bool $published = true): void
    {
        $p = new AreaServicePage();
        $p->forceFill([
            'area_id' => $area->id, 'service_id' => $service->id,
            'h1' => 'h', 'intro' => 'i', 'faqs' => [['q' => 'س', 'a' => 'ج']],
            'is_published' => $published, 'content_status' => 'ready',
        ])->saveQuietly();
    }

    public function test_links_line_is_completed_keeping_order_and_dropping_unpublished(): void
    {
        $service = new Service();
        $service->forceFill(['slug' => 'ac-repair', 'name_ar' => 'إصلاح', 'is_published' => true, 'body' => implode("\n", [
            'مقدمة.',
            '',
            '## إصلاح أعطال التكييف في كل مناطق الخدمة',
            '',
            'بنقدم الخدمة في المناطق دي:',
            '',
            '[التجمع الخامس](/areas/tagamoa/ac-repair)، [بدر](/areas/badr/ac-repair)، [قديمة](/areas/old/ac-repair)',
            '',
            'مش لاقي منطقتك؟ [شوف كل مناطق الخدمة](/areas) أو كلّمنا.',
        ])])->saveQuietly();

        $this->page($this->area('tagamoa', 'التجمع الخامس'), $service);
        $this->page($this->area('badr', 'بدر'), $service);
        $this->page($this->area('dokki', 'الدقي'), $service);          // ناقصة من السطر
        $this->page($this->area('old', 'قديمة'), $service, false);     // اتلغى نشرها
        $this->page($this->area('haram', 'الهرم'), $service);          // ناقصة من السطر

        $this->assertTrue(ServiceAreaLinks::refresh($service->fresh()));
        $body = $service->fresh()->body;

        $this->assertStringContainsString(
            '[التجمع الخامس](/areas/tagamoa/ac-repair)، [بدر](/areas/badr/ac-repair)، [الدقي](/areas/dokki/ac-repair)، [الهرم](/areas/haram/ac-repair)',
            $body
        );
        $this->assertStringNotContainsString('/areas/old/ac-repair', $body);
        $this->assertStringContainsString('مش لاقي منطقتك؟ [شوف كل مناطق الخدمة](/areas) أو كلّمنا.', $body);
        $this->assertStringContainsString("## إصلاح أعطال التكييف في كل مناطق الخدمة", $body);

        // مرة تانية: مفيش تغيير.
        $this->assertFalse(ServiceAreaLinks::refresh($service->fresh()));
    }

    public function test_body_without_a_links_line_is_left_alone(): void
    {
        $service = new Service();
        $service->forceFill(['slug' => 'ac-repair', 'name_ar' => 'إصلاح', 'is_published' => true,
            'body' => "مقدمة فيها رابط واحد [المعادي](/areas/maadi/ac-repair) جوه جملة."])->saveQuietly();
        $this->page($this->area('maadi', 'المعادي'), $service);

        $this->assertFalse(ServiceAreaLinks::refresh($service->fresh()));
    }
}
