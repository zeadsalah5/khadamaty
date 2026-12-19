<?php

namespace Tests\Feature;

use App\Filament\Resources\BrandServicePageResource\Pages\EditBrandServicePage;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Service;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** وصف SEO الطويل، وصورة صفحات (ماركة × خدمة)، وصورة /services. */
class EditorFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_seo_description_up_to_255_saves_and_longer_shows_an_error(): void
    {
        $service = Service::query()->firstOrFail();
        $ok = str_repeat('ص', 187);

        Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
            ->assertSee('عدد الحروف:')
            ->set('data.seo_description', $ok)
            ->call('save')
            ->assertHasNoFormErrors(['seo_description']);
        $this->assertSame($ok, $service->fresh()->seo_description);

        Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
            ->set('data.seo_description', str_repeat('ص', 256))
            ->call('save')
            ->assertHasFormErrors(['seo_description' => 'max'])
            ->assertSee('الوصف أطول من 255 حرف');
        $this->assertSame($ok, $service->fresh()->seo_description); // مااتحفظش
    }

    public function test_brand_service_page_has_image_fields_and_renders_image_with_h1_alt(): void
    {
        $brand = Brand::query()->firstOrFail();
        $brand->forceFill(['is_published' => true])->saveQuietly();
        $service = Service::query()->firstOrFail();
        $service->forceFill(['is_published' => true])->saveQuietly();

        $page = BrandServicePage::query()->firstOrNew(['brand_id' => $brand->id, 'service_id' => $service->id]);
        $page->forceFill([
            'h1' => 'صيانة تجربة', 'intro' => 'مقدمة', 'common_faults' => ['عطل'],
            'symptoms' => ['a'], 'steps' => [['title' => 'a', 'text' => 'b']], 'faqs' => [['q' => 'س', 'a' => 'ج']],
            'is_published' => true, 'content_status' => 'ready',
        ])->saveQuietly();

        Livewire::test(EditBrandServicePage::class, ['record' => $page->getRouteKey()])
            ->assertOk()->assertSee('صورة الصفحة (اختياري)')->assertSee('نص بديل للصورة');

        $page->forceFill(['image' => 'x.webp', 'image_alt' => null])->saveQuietly();
        $html = $this->get($page->path())->assertOk()->getContent();
        $this->assertStringContainsString('/images/brand-services/x.webp', $html);
        $this->assertStringContainsString('alt="صيانة تجربة"', $html);
    }

    public function test_services_hub_shows_page_image(): void
    {
        Settings::set('page_image_services', 'svc.webp', 'page_images');
        $html = $this->get('/services')->assertOk()->getContent();
        $this->assertStringContainsString('/images/pages/svc.webp', $html);
    }
}
