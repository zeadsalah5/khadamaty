<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Support\Search\ArabicText;
use App\Support\Search\SearchIndex;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** بحث الموقع: المنشور بس + تطبيع عربي + ترتيب + noindex + escaping + عدّاد مستقل. */
class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        Cache::flush();
    }

    protected function service(string $slug, string $name, bool $published = true, array $extra = []): Service
    {
        return Service::create($extra + ['slug' => $slug, 'name_ar' => $name, 'excerpt' => 'وصف', 'body' => 'متن', 'is_published' => $published]);
    }

    protected function area(string $slug, string $name, bool $published = true): Area
    {
        return Area::create(['slug' => $slug, 'name_ar' => $name, 'is_published' => $published]);
    }

    protected function urls(string $q): array
    {
        return array_map(fn ($r) => parse_url($r['url'], PHP_URL_PATH), SearchIndex::search($q, 50));
    }

    public function test_finds_every_published_content_type(): void
    {
        $s = $this->service('s1', 'زمردة الخدمات');
        $a = $this->area('a1', 'زمردة المنطقة');
        $b = Brand::create(['slug' => 'b1', 'name_ar' => 'زمردة الماركة', 'is_published' => true]);
        Post::create(['slug' => 'p1', 'title_ar' => 'مقال زمردة', 'body' => 'متن', 'is_published' => true, 'published_at' => now()]);
        Page::create(['slug' => 'g1', 'title' => 'صفحة زمردة', 'body' => 'متن', 'is_published' => true]);
        AreaServicePage::create(['area_id' => $a->id, 'service_id' => $s->id, 'h1' => 'زمردة هنا', 'is_published' => true]);
        BrandServicePage::create(['brand_id' => $b->id, 'service_id' => $s->id, 'h1' => 'زمردة هناك', 'is_published' => true]);

        $this->assertEqualsCanonicalizing(
            ['/services/s1', '/areas/a1', '/brands/b1', '/blog/p1', '/pages/g1', '/areas/a1/s1', '/brands/b1/s1'],
            $this->urls('زمردة')
        );
    }

    public function test_drafts_todo_and_pages_with_unpublished_parents_never_appear(): void
    {
        $s = $this->service('live', 'خدمة عادية');
        $this->service('draft', 'زمردة مسودة', false);
        $this->service('todo', 'زمردة', true, ['body' => 'TODO: يتكتب']);
        $hidden = $this->area('hidden', 'منطقة مخفية', false);
        AreaServicePage::create(['area_id' => $hidden->id, 'service_id' => $s->id, 'h1' => 'زمردة', 'is_published' => true]);
        Post::create(['slug' => 'dp', 'title_ar' => 'زمردة', 'body' => 'متن', 'is_published' => false]);
        Page::create(['slug' => 'dg', 'title' => 'زمردة', 'body' => 'متن', 'is_published' => false]);

        $this->assertSame([], $this->urls('زمردة'));
        $this->get('/search?q=' . urlencode('زمردة'))->assertOk()->assertSee('data-search-empty', false)->assertDontSee('زمردة مسودة');
        $this->getJson('/search/suggest?q=' . urlencode('زمردة'))->assertOk()->assertExactJson(['items' => []]);
    }

    public function test_publishing_and_unpublishing_refreshes_the_index(): void
    {
        $s = $this->service('x', 'زمردة', false);
        $this->assertSame([], $this->urls('زمردة'));
        $s->update(['is_published' => true]);
        $this->assertSame(['/services/x'], $this->urls('زمردة'));
        $s->update(['is_published' => false]);
        $this->assertSame([], $this->urls('زمردة'));
    }

    public function test_arabic_normalisation(): void
    {
        $this->assertSame('اصلاح ثلاجه علي 15', ArabicText::normalize('إِصْلاح ثلاّجة، على ١٥'));

        $this->service('fix', 'إصلاح الثلاجة');
        foreach (['اصلاح ثلاجه', 'أصلاح الثلاجة', 'إِصْلَاح', 'ثلاجات', 'وإصلاح', 'اصـــلاح'] as $q) {
            $this->assertSame(['/services/fix'], $this->urls($q), $q);
        }
    }

    public function test_prefix_typo_and_synonyms(): void
    {
        $this->service('ac', 'تركيب تكييف');
        Brand::create(['slug' => 'samsung', 'name_ar' => 'سامسونج', 'is_published' => true]);

        $this->assertSame(['/services/ac'], $this->urls('ترك'));          // لسه بيكتب
        $this->assertSame(['/services/ac'], $this->urls('تركييب'));       // خطأ إملائي
        $this->assertSame(['/services/ac'], $this->urls('مكيف'));         // مرادف
        $this->assertSame(['/brands/samsung'], $this->urls('SAMSUNG'));

        Settings::set('search_synonyms', [['words' => 'تركيب، تأسيس']], 'search');
        $this->assertSame(['/services/ac'], $this->urls('تاسيس'));
    }

    public function test_title_match_ranks_first_and_all_words_are_required_when_possible(): void
    {
        Post::create(['slug' => 'mention', 'title_ar' => 'نصايح', 'body' => 'كلام طويل عن شحن فريون وحاجات تانية كتير', 'is_published' => true]);
        $this->service('gas', 'شحن فريون');
        $this->service('other', 'شحن بطاريات');

        $this->assertSame(['/services/gas', '/blog/mention'], $this->urls('شحن فريون'));
    }

    public function test_main_entity_page_ranks_before_articles_about_it(): void
    {
        Brand::create(['slug' => 'samsung', 'name_ar' => 'سامسونج', 'h1' => 'تكييفات سامسونج: من أول فتحات الهوا لحد كود العطل', 'intro' => 'كلام عام', 'is_published' => true]);
        $area = $this->area('nasr-city', 'مدينة نصر');
        $service = $this->service('ac-maintenance', 'صيانة تكييف (دورية)');
        AreaServicePage::create(['area_id' => $area->id, 'service_id' => $service->id, 'h1' => 'صيانة تكييف مدينة نصر', 'is_published' => true]);
        foreach (['سامسونج', 'مدينة نصر', 'صيانة تكييف'] as $i => $name) {
            Post::create(['slug' => "about-$i", 'title_ar' => "$name نصايح", 'excerpt' => "$name $name", 'body' => "$name $name $name", 'is_published' => true]);
        }

        $this->assertSame('/brands/samsung', $this->urls('سامسونج')[0]);
        $this->assertSame('/areas/nasr-city', $this->urls('مدينة نصر')[0]);
        $this->assertSame('/services/ac-maintenance', $this->urls('صيانة تكييف')[0]);
        $this->assertSame('/areas/nasr-city/ac-maintenance', $this->urls('صيانة تكييف مدينة نصر')[0]);
    }

    public function test_page_is_noindex_and_out_of_sitemap(): void
    {
        $this->service('gas', 'شحن فريون');
        foreach (['/search', '/search?q=' . urlencode('فريون')] as $url) {
            $this->get($url)->assertOk()->assertSee('<meta name="robots" content="noindex,follow">', false);
        }
        $this->get('/sitemap-pages.xml')->assertOk()->assertDontSee('/search');
    }

    public function test_output_is_escaped_and_bad_input_is_safe(): void
    {
        $this->service('gas', 'شحن <img src=x onerror=1> فريون');
        $this->get('/search?q=' . urlencode('"><script>alert(1)</script> فريون'))->assertOk()
            ->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x', false)
            ->assertSee('<mark>فريون</mark>', false);

        foreach (['/search?q[]=a', '/search?q=%FF%FE', '/search?q=' . str_repeat('a', 3000), '/search?q=x&page=-5', '/search?q=%23%23'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_results_are_paginated(): void
    {
        for ($i = 1; $i <= 23; $i++) {
            $this->service("s$i", "زمردة $i");
        }
        $q = urlencode('زمردة');
        $this->assertSame(20, substr_count($this->get("/search?q=$q")->getContent(), 'class="py-5"'));
        $this->assertSame(3, substr_count($this->get("/search?q=$q&page=2")->assertOk()->getContent(), 'class="py-5"'));
    }

    public function test_texts_come_from_settings_and_header_has_the_button(): void
    {
        Settings::set('search_label', 'دوّر', 'search');
        Settings::set('search_empty_title', 'ولا حاجة عن :q', 'search');
        $this->get('/about')->assertSee('data-search-open', false)->assertSee('aria-label="دوّر"', false);
        $this->get('/search?q=zzzzzz')->assertSee('ولا حاجة عن zzzzzz')->assertSee('#booking', false);
    }

    public function test_search_is_throttled_without_blocking_other_forms(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/search')->assertOk();
        }
        $this->get('/search')->assertStatus(429);
        $this->getJson('/search/suggest?q=ab')->assertOk();
        $this->assertNotSame(429, $this->post('/booking', [])->getStatusCode());
    }

    public function test_dashboard_tab_shows_defaults_and_saves(): void
    {
        $this->seed();
        $this->actingAs(\App\Models\User::where('role', 'admin')->firstOrFail());

        \Livewire\Livewire::test(\App\Filament\Pages\ManageSiteSettings::class)
            ->assertFormSet(['search_label' => 'بحث'])
            ->fillForm(['search_label' => 'دوّر', 'search_popular' => ['صيانة شارب']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('دوّر', site('search_label'));
        $this->assertCount(count(config('site.search_synonyms')), site('search_synonyms'));
        $this->get('/search')->assertSee('صيانة شارب');
    }
}
