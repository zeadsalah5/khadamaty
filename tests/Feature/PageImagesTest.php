<?php

namespace Tests\Feature;

use App\Filament\Pages\ManagePageImages;
use App\Models\Area;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * صور الصفحات الثابتة («صور الصفحات» في الداشبورد) وصورة صفحة المنطقة:
 * بتظهر تحت العنوان، النص البديل بيرجع لعنوان الصفحة، ومفيش صورة = مفيش حاجة.
 */
class PageImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_images_admin_page_uploads_and_pages_render(): void
    {
        Storage::fake('pages');
        $this->seed();
        $this->actingAs(User::factory()->create(['role' => 'editor']));

        Livewire::test(ManagePageImages::class)
            ->assertOk()
            ->assertSee('صور الصفحات')
            ->set('data.page_image_about', [UploadedFile::fake()->image('a.jpg', 1600, 900)])
            ->set('data.page_image_alt_about', 'فريق خدماتي')
            ->call('save')
            ->assertHasNoErrors();

        $file = Settings::get('page_image_about');
        $this->assertIsString($file);
        $this->assertStringEndsWith('.webp', $file);
        Storage::disk('pages')->assertExists($file);
        $url = Storage::disk('pages')->url($file);

        $html = $this->get('/about')->assertOk()->getContent();
        $this->assertStringContainsString($url, $html);
        $this->assertStringContainsString('alt="فريق خدماتي"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);

        // من غير alt => عنوان الصفحة
        Settings::set('page_image_faq', $file, 'page_images');
        $this->assertStringContainsString('alt="الأسئلة الشائعة"', $this->get('/faq')->getContent());

        // من غير صورة => مفيش غلاف
        $this->assertStringNotContainsString('aspect-video', $this->get('/contact')->getContent());

        // المدونة: الصفحة الرئيسية بس مش التصنيفات
        Settings::set('page_image_blog', $file, 'page_images');
        $this->assertStringContainsString($url, $this->get('/blog')->getContent());
        $cat = \App\Models\PostCategory::first();
        if ($cat) {
            $this->assertStringNotContainsString($url, $this->get('/blog/category/' . $cat->slug)->getContent());
        }

        foreach (['/prices', '/request-service', '/diagnose', '/ac-calculator', '/warranty', '/areas', '/brands'] as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_area_image_renders_with_alt_fallback(): void
    {
        $this->seed();
        $area = Area::query()->first();
        $this->assertNotNull($area);
        $area->forceFill(['is_published' => true, 'content_status' => 'ready', 'reviewed_by' => 1])->saveQuietly();

        $html = $this->get('/areas/' . $area->slug)->getContent();
        $this->assertStringNotContainsString('/images/areas/', $html);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(\App\Filament\Resources\AreaResource\Pages\EditArea::class, ['record' => $area->getRouteKey()])
            ->assertOk()
            ->assertSee('صورة المنطقة (اختياري)')
            ->assertSee('نص بديل للصورة');

        $area->forceFill(['image' => 'x.webp', 'image_alt' => null])->saveQuietly();
        $html = $this->get('/areas/' . $area->slug)->getContent();
        $h1 = filled($area->h1) ? $area->h1 : 'خدمات التكييف في ' . $area->name_ar;
        $this->assertStringContainsString('/images/areas/x.webp', $html);
        $this->assertStringContainsString('alt="' . e($h1) . '"', $html);
    }
}
