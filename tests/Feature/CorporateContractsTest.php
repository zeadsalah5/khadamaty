<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageCorporatePage;
use App\Filament\Resources\BookingResource;
use App\Models\Booking;
use App\Models\User;
use App\Support\CorporateContracts;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * صفحة عقود الشركات: الحاسبة مخفية لحد ما الأسعار تتملي من الداشبورد،
 * والطلب بيتسجل في الحجوزات (kind = corporate) بتقدير محسوب على السيرفر.
 */
class CorporateContractsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    protected function setPrices(): void
    {
        Settings::set('corp_rate_split', 450, 'corporate');
        Settings::set('corp_rate_cassette', 650, 'corporate');
        Settings::set('corp_discount_tiers', [
            ['min_units' => 10, 'percent' => 10],
            ['min_units' => 25, 'percent' => 18],
        ], 'corporate');
        Settings::set('corp_sla_options', [
            ['label' => 'استجابة خلال 24 ساعة', 'percent' => 0],
            ['label' => 'أولوية خلال 6 ساعات', 'percent' => 12],
            ['label' => 'طوارئ 24/7 خلال ساعتين', 'percent' => null],
        ], 'corporate');
    }

    public function test_page_without_prices_shows_quote_form_but_no_calculator(): void
    {
        $this->assertFalse(CorporateContracts::ready());

        $html = $this->get('/corporate-ac-contracts')->assertOk()->getContent();

        $this->assertStringContainsString('عقود صيانة تكييفات للشركات والمكاتب', $html);
        $this->assertStringContainsString('id="quote"', $html);
        $this->assertStringNotContainsString('data-corp-calc', $html);
        $this->assertStringNotContainsString('ج.م للزيارة', $html);
        $this->assertStringContainsString('"FAQPage"', $html);
        $this->assertStringContainsString('/#business', $html);
        $this->assertStringContainsString('index,follow', $html);
    }

    public function test_whatsapp_button_uses_normalized_number(): void
    {
        Settings::set('whatsapp', '2001019760562', 'company');

        $html = $this->get('/corporate-ac-contracts')->assertOk()->getContent();

        $this->assertStringContainsString('https://wa.me/201019760562', $html);
        $this->assertStringNotContainsString('wa.me/2001019760562', $html);
    }

    public function test_calculator_appears_with_only_priced_types_and_sla_levels(): void
    {
        $this->setPrices();

        $html = $this->get('/corporate-ac-contracts')->assertOk()->getContent();

        $this->assertStringContainsString('data-corp-calc', $html);
        $this->assertStringContainsString('data-corp-unit="split"', $html);
        $this->assertStringContainsString('data-corp-unit="cassette"', $html);
        $this->assertStringNotContainsString('data-corp-unit="ducted"', $html);
        $this->assertStringContainsString('+12%', $html);
        // المستوى اللي ملوش سعر مايظهرش كاختيار في الحاسبة
        $this->assertSame(2, count(CorporateContracts::pricedSlaOptions()));
    }

    public function test_estimate_formula(): void
    {
        $this->setPrices();

        // 8 سبليت + 4 كاسيت = 12 جهاز (خصم 10%)، ربع سنوي (4 زيارات)، أولوية 6 ساعات (+12%)، ضريبة 14%
        $e = CorporateContracts::estimate(['split' => 8, 'cassette' => 4], 1, 1);

        $perVisit = 8 * 450 + 4 * 650;                 // 6200
        $net = $perVisit * 4 * 0.9 * 1.12;             // 24998.4
        $this->assertSame(6200, $e['per_visit']);
        $this->assertSame(12, $e['total_units']);
        $this->assertEquals(10.0, $e['discount_percent']);
        $this->assertSame((int) round($net), $e['annual_net']);
        $this->assertSame((int) round($net * 1.14), $e['annual_total']);
        $this->assertSame((int) round($net * 1.14 / 12), $e['monthly']);
        $this->assertSame('أولوية خلال 6 ساعات', $e['sla']);
    }

    public function test_quote_is_saved_as_corporate_booking_with_server_estimate(): void
    {
        $this->setPrices();

        $this->from('/corporate-ac-contracts')->post('/corporate-ac-contracts/quote', [
            'company' => 'شركة تجربة',
            'name' => 'أحمد محمود',
            'contact_role' => 'مدير المرافق',
            'phone' => '+20 101 234 5678',
            'area' => 'التجمع الخامس',
            'units' => ['split' => 8, 'cassette' => 4, 'ducted' => 3],
            'frequency' => 1,
            'sla' => 0,
        ])->assertRedirect('/corporate-ac-contracts#quote')->assertSessionHas('corporate_success');

        $b = Booking::query()->latest('id')->firstOrFail();
        $this->assertTrue($b->isCorporate());
        $this->assertSame('شركة تجربة', $b->company);
        $this->assertSame('01012345678', $b->phone);
        $this->assertSame('عقد صيانة شركات', $b->service);
        $this->assertSame(15, (int) $b->devices_count);
        // الكونسيلد ملوش سعر => مش في التقدير، والتقدير من السيرفر
        $this->assertSame(6200, $b->estimate['per_visit']);
        $this->assertSame('ربع سنوي', $b->estimate['frequency']);
    }

    public function test_quote_without_prices_records_units_and_frequency(): void
    {
        $this->from('/corporate-ac-contracts')->post('/corporate-ac-contracts/quote', [
            'company' => 'عيادة تجربة',
            'name' => 'منى علي',
            'phone' => '01012345678',
            'area' => 'المعادي',
            'units' => ['ducted' => 6],
            'frequency' => 2,
        ])->assertSessionHas('corporate_success');

        $b = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame([['type' => 'كونسيلد / مركزي / VRF', 'count' => 6]], $b->estimate['units']);
        $this->assertSame('شهري', $b->estimate['frequency']);
        $this->assertArrayNotHasKey('annual_total', $b->estimate);
    }

    public function test_quote_validation_requires_units_and_respects_minimum(): void
    {
        Settings::set('corp_min_units', 5, 'corporate');

        $this->from('/corporate-ac-contracts')->post('/corporate-ac-contracts/quote', [
            'company' => 'شركة', 'name' => 'أحمد محمود', 'phone' => '01012345678', 'area' => 'المعادي',
            'units' => ['split' => 0],
        ])->assertRedirect('/corporate-ac-contracts#quote')->assertSessionHasErrorsIn('corporate', ['units']);

        $this->from('/corporate-ac-contracts')->post('/corporate-ac-contracts/quote', [
            'company' => 'شركة', 'name' => 'أحمد محمود', 'phone' => '01012345678', 'area' => 'المعادي',
            'units' => ['split' => 3],
        ])->assertSessionHasErrorsIn('corporate', ['units']);

        $this->assertSame(0, Booking::query()->where('kind', 'corporate')->count());
    }

    public function test_home_booking_still_defaults_to_home_kind(): void
    {
        $this->from('/request-service')->post('/booking', [
            'name' => 'أحمد محمود', 'phone' => '01012345678', 'area' => 'المعادي', 'service' => 'صيانة',
        ]);

        $this->assertSame('home', Booking::query()->latest('id')->value('kind'));
    }

    public function test_footer_links_to_page_once(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, strrpos($html, '<footer'));

        $this->assertSame(1, substr_count($footer, '/corporate-ac-contracts"'));
        $this->assertStringContainsString('عقود الشركات', $footer);
    }

    public function test_footer_migration_appends_link_without_duplicates(): void
    {
        $migration = require database_path('migrations/2026_12_25_000100_add_corporate_link_to_footer_menu.php');

        \App\Models\MenuItem::query()->where('url', '/corporate-ac-contracts')->delete();
        $before = \App\Models\MenuItem::query()->where('location', 'footer')->count();
        $migration->up();
        $migration->up();

        $this->assertSame($before + 1, \App\Models\MenuItem::query()->where('location', 'footer')->count());
        $last = \App\Models\MenuItem::query()->where('location', 'footer')->orderByDesc('sort')->first();
        $this->assertSame('/corporate-ac-contracts', $last->url);
    }

    public function test_page_is_in_sitemap_and_llms(): void
    {
        $this->get('/sitemap-pages.xml')->assertOk()->assertSee('/corporate-ac-contracts', false);
        $this->get('/llms.txt')->assertOk()->assertSee('/corporate-ac-contracts', false);
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(ManageCorporatePage::getUrl())->assertOk();

        Booking::create(['kind' => 'corporate', 'company' => 'شركة', 'name' => 'أحمد', 'phone' => '01012345678',
            'area' => 'المعادي', 'service' => 'عقد صيانة شركات', 'devices_count' => 12,
            'estimate' => ['units' => [['type' => 'سبليت', 'count' => 12]]]]);
        $this->actingAs($admin)->get(BookingResource::getUrl())->assertOk()->assertSee('شركة');
    }
}
