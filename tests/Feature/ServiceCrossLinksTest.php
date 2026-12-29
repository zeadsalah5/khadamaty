<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Service;
use App\Support\ServiceCrossLinks;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * صندوق «خدمة قريبة»: تركيب تكييف ↔ فك وتركيب تكييف — في صفحة الخدمة، و(المنطقة × الخدمة)
 * بلينك لنفس المنطقة لو ليها صفحة، ومابيظهرش لو الخدمة التانية مش منشورة.
 */
class ServiceCrossLinksTest extends TestCase
{
    use RefreshDatabase;

    protected Service $install;

    protected Service $relocation;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();

        $this->install = Service::where('slug', 'ac-installation')->firstOrFail();
        $this->install->forceFill(['is_published' => true])->saveQuietly();

        $this->relocation = Service::where('slug', 'ac-relocation')->first()
            ?? tap($this->install->replicate(), function (Service $s) {
                $s->slug = 'ac-relocation';
                $s->name_ar = 'فك وتركيب تكييف';
                $s->is_published = true;
                $s->saveQuietly();
            });
        $this->relocation->forceFill(['is_published' => true])->saveQuietly();
        Cache::flush();
    }

    public function test_installation_page_links_to_relocation_and_back(): void
    {
        $this->get('/services/ac-installation')->assertOk()
            ->assertSee('data-cross-link', false)
            ->assertSee('بتعزّل وعندك تكييف قديم؟')
            ->assertSee('href="/services/ac-relocation"', false);

        $this->get('/services/ac-relocation')->assertOk()
            ->assertSee('اشتريت تكييف جديد؟')
            ->assertSee('href="/services/ac-installation"', false);
    }

    public function test_area_page_links_to_same_area_relocation_page_when_published(): void
    {
        $area = Area::query()->firstOrFail();
        $area->forceFill(['is_published' => true])->saveQuietly();

        $this->assertSame('/services/ac-relocation', ServiceCrossLinks::for('ac-installation', $area)['url']);

        $page = new AreaServicePage([
            'area_id' => $area->id, 'service_id' => $this->relocation->id,
            'h1' => 'فك وتركيب تكييف في ' . $area->name_ar, 'is_published' => true,
        ]);
        $page->saveQuietly();

        $this->assertSame('/areas/' . $area->slug . '/ac-relocation', ServiceCrossLinks::for('ac-installation', $area)['url']);
    }

    public function test_box_hidden_when_target_unpublished_or_no_pair(): void
    {
        $this->relocation->forceFill(['is_published' => false])->saveQuietly();
        Cache::flush();

        $this->assertNull(ServiceCrossLinks::for('ac-installation'));
        $this->assertNull(ServiceCrossLinks::for('ac-maintenance'));
        $this->get('/services/ac-installation')->assertOk()->assertDontSee('data-cross-link', false);
    }

    public function test_pairs_come_from_dashboard_settings(): void
    {
        Settings::set('service_cross_links', [
            ['from' => 'ac-installation', 'to' => 'ac-relocation', 'lead' => 'سؤال من الداشبورد', 'text' => 'زرار من الداشبورد', 'sub' => ''],
        ], 'seo');

        $this->get('/services/ac-installation')->assertOk()
            ->assertSee('سؤال من الداشبورد')->assertSee('زرار من الداشبورد');
    }
}
