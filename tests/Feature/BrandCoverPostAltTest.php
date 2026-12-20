<?php

namespace Tests\Feature;

use App\Filament\Resources\BrandResource\Pages\EditBrand;
use App\Filament\Resources\PostResource\Pages\EditPost;
use App\Models\Brand;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** صورة غلاف الماركة (الصفحة + الكارت + og:image)، ووصف صورة المقال المنفصل عن العنوان. */
class BrandCoverPostAltTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_cover_shows_on_page_card_and_og_image(): void
    {
        $this->seed();
        $brand = Brand::query()->firstOrFail();
        $brand->forceFill(['is_published' => true, 'h1' => null])->saveQuietly();

        // من غير صورة: مفيش غلاف، وog:image هي العامة.
        $html = $this->get('/brands/' . $brand->slug)->assertOk()->getContent();
        $this->assertStringNotContainsString('/images/brand-covers/', $html);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(EditBrand::class, ['record' => $brand->getRouteKey()])
            ->assertOk()->assertSee('صورة الغلاف (اختياري)')->assertSee('وصف الصورة (alt)');

        $brand->forceFill(['cover' => 'c.webp', 'cover_alt' => 'فني بيصلّح تكييف شارب'])->saveQuietly();
        $html = $this->get('/brands/' . $brand->slug)->getContent();
        $this->assertStringContainsString('src="/images/brand-covers/c.webp" alt="فني بيصلّح تكييف شارب"', $html);
        $this->assertMatchesRegularExpression('#<meta property="og:image" content="https?://[^"]+/images/brand-covers/c\.webp">#', $html);

        $index = $this->get('/brands')->assertOk()->getContent();
        $this->assertStringContainsString('src="/images/brand-covers/c.webp" alt="فني بيصلّح تكييف شارب"', $index);

        // alt فاضي => عنوان الصفحة في الصفحة، واسم الماركة في الكارت.
        $brand->forceFill(['cover_alt' => null, 'h1' => 'صيانة تكييف تجربة'])->saveQuietly();
        $this->assertStringContainsString('alt="صيانة تكييف تجربة"', $this->get('/brands/' . $brand->slug)->getContent());
        $this->assertStringContainsString('alt="' . e($brand->name_ar) . '"', $this->get('/brands')->getContent());
    }

    public function test_post_cover_alt_is_used_with_title_fallback(): void
    {
        $cat = PostCategory::query()->create(['slug' => 'faults', 'name_ar' => 'أعطال']);
        $post = new Post();
        $post->forceFill(['slug' => 'alt-test', 'title_ar' => 'عنوان المقال', 'excerpt' => 'x', 'body' => 'نص',
            'cover' => 'p.webp', 'category_id' => $cat->id, 'is_published' => true, 'published_at' => now(),
            'content_status' => 'ready'])->saveQuietly();

        $this->assertStringContainsString('alt="عنوان المقال"', $this->get('/blog/alt-test')->getContent());

        $post->forceFill(['cover_alt' => 'فني بيغسل فلتر التكييف'])->saveQuietly();
        $this->assertStringContainsString('alt="فني بيغسل فلتر التكييف"', $this->get('/blog/alt-test')->getContent());
        $this->assertStringContainsString('alt="فني بيغسل فلتر التكييف"', $this->get('/blog')->getContent());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->assertOk()->assertSee('وصف الصورة (alt)');
    }
}
