<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Brand;
use App\Models\Post;
use App\Models\Review;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** تعديلات ملف phase0: الضمان، H1 الماركة، Markdown في الحقول النصية، أهم المناطق، ماركة المقالة، schema. */
class PhaseZeroChangesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    public function test_warranty_is_indexed_and_in_sitemap_only_when_filled(): void
    {
        $this->get('/warranty')->assertOk()->assertSee('noindex', false);
        $this->assertStringNotContainsString('/warranty', $this->get('/sitemap-pages.xml')->getContent());

        Settings::set('warranty_scope', 'ضمان على الشغل', 'warranty');
        Settings::set('warranty_exclusions', 'سوء الاستخدام', 'warranty');
        Cache::flush(); // الـ sitemap متكاش

        $this->get('/warranty')->assertOk()->assertDontSee('noindex', false);
        $this->assertStringContainsString('/warranty', $this->get('/sitemap-pages.xml')->getContent());
    }

    public function test_reviews_page_has_no_rating_schema(): void
    {
        Review::create(['name' => 'عميل', 'rating' => 5, 'body' => 'خدمة ممتازة جداً ومواعيد مظبوطة.', 'status' => 'approved']);

        $this->get('/reviews')->assertOk()->assertSee('خدمة ممتازة جداً')
            ->assertDontSee('AggregateRating', false)->assertDontSee('"Review"', false);
    }

    public function test_blog_post_schema_is_blogposting(): void
    {
        $this->artisan('khadamaty:publish-content', ['type' => 'post', 'key' => 'sharp-ac-error-9-5'])->assertSuccessful();

        $this->get('/blog/sharp-ac-error-9-5')->assertOk()->assertSee('"BlogPosting"', false);
    }

    public function test_brand_h1_comes_from_dashboard_with_old_fallback(): void
    {
        $brand = Brand::query()->published()->firstOrFail();
        $html = $this->get('/brands/' . $brand->slug)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<h1[^>]*>(خدمات|صيانة) تكييفات ' . preg_quote($brand->name_ar, '/') . '<\/h1>/u', $html);

        $brand->update(['h1' => 'صيانة وإصلاح تكييف ' . $brand->name_ar . ' في البيت']);

        $this->get('/brands/' . $brand->slug)->assertOk()
            ->assertSee('<h1 class="text-3xl md:text-4xl font-extrabold mb-3">صيانة وإصلاح تكييف ' . $brand->name_ar . ' في البيت</h1>', false);
    }

    public function test_inline_markdown_keeps_internal_links_only(): void
    {
        $html = (string) inline_md('شوف [مواعيد الصيانة](/blog/x) و[موقع برّه](https://evil.example) و<script>alert(1)</script> **مهم**');

        $this->assertStringContainsString('<a href="/blog/x"', $html);
        $this->assertStringContainsString('>مواعيد الصيانة</a>', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertStringContainsString('موقع برّه', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<strong>مهم</strong>', $html);
        $this->assertSame('شوف مواعيد الصيانة', md_plain('شوف [مواعيد الصيانة](/blog/x)'));
    }

    public function test_brand_faults_render_markdown_links(): void
    {
        $brand = Brand::query()->published()->firstOrFail();
        $faults = (array) $brand->common_faults;
        $faults[0] = 'التكييف بيفصل [اعرف السبب](/blog/ac-noise)';
        $brand->update(['common_faults' => $faults]);

        $html = $this->get('/brands/' . $brand->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<a href="/blog/ac-noise"', $html);
        $this->assertStringNotContainsString('[اعرف السبب]', $html);
    }

    public function test_footer_shows_featured_areas_in_order(): void
    {
        Area::query()->update(['is_featured' => false, 'featured_order' => null]);
        $areas = Area::query()->orderBy('id')->take(2)->get();
        Area::whereIn('id', $areas->pluck('id'))->update(['is_published' => true]);
        $areas[0]->update(['is_featured' => true, 'featured_order' => 2]);
        $areas[1]->update(['is_featured' => true, 'featured_order' => 1]);

        $this->assertSame([$areas[1]->slug, $areas[0]->slug], array_column(Area::featuredList(), 'slug'));

        $html = $this->get('/about')->assertOk()->getContent();
        $this->assertLessThan(
            strpos($html, '/areas/' . $areas[0]->slug . '"'),
            strpos($html, '/areas/' . $areas[1]->slug . '"')
        );
    }

    public function test_post_linked_to_brand_gets_brand_breadcrumb_and_box(): void
    {
        $this->artisan('khadamaty:publish-content', ['type' => 'post', 'key' => 'sharp-ac-error-9-5'])->assertSuccessful();
        $brand = Brand::query()->published()->firstOrFail();
        $post = Post::where('slug', 'sharp-ac-error-9-5')->firstOrFail();

        $this->get('/blog/' . $post->slug)->assertOk()->assertDontSee('data-post-brand', false);

        $post->update(['brand_id' => $brand->id]);

        $html = $this->get('/blog/' . $post->slug)->assertOk()->getContent();
        $this->assertStringContainsString('data-post-brand', $html);
        $this->assertStringContainsString('كل خدمات ' . $brand->name_ar, $html);
        $this->assertStringContainsString('"name":"الماركات"', $html);
    }
}
