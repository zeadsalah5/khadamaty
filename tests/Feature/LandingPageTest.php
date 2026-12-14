<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** صفحات الإعلانات /lp/*: noindex + برّه الـ sitemap + العنوان من المنطقة، ومفيش طباعة لكلمة البحث. */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    public function test_all_pages_render_noindex_with_call_buttons(): void
    {
        Settings::set('phone', '01019760562', 'company');
        Settings::set('phone_tel', '+201019760562', 'company');

        foreach (array_keys(config('landing.pages')) as $page) {
            $this->get('/lp/' . $page)->assertOk()
                ->assertSee('noindex,nofollow', false)
                ->assertSee('href="tel:', false)
                ->assertSee('اضغط للاتصال')
                ->assertDontSee('<nav', false);
        }
        $this->get('/lp/not-a-page')->assertNotFound();
    }

    public function test_headline_uses_area_from_keyword_or_param_and_never_prints_keyword(): void
    {
        $area = Area::query()->firstOrFail();
        Area::whereKey($area->id)->update(['is_published' => true]);

        $this->get('/lp/maintenance-cairo?kw=' . urlencode('سعر صيانة تكييف ' . $area->name_ar . ' رخيص'))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee($area->name_ar . ' — فني يوصلك النهارده')
            ->assertDontSee('رخيص');

        $this->get('/lp/piping?area=' . $area->slug)->assertOk()->assertSee('تأسيس مواسير تكييف في ' . $area->name_ar);

        $this->get('/lp/piping?kw=' . urlencode('كلمة مالهاش منطقة'))->assertOk()
            ->assertSee(config('landing.pages.piping.headline'))->assertDontSee('مالهاش');
    }

    public function test_landing_pages_are_not_in_sitemaps(): void
    {
        foreach (['/sitemap.xml', '/sitemap-pages.xml'] as $sm) {
            $this->assertStringNotContainsString('/lp/', $this->get($sm)->getContent());
        }
    }
}
