<?php

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات الصفحة الرئيسية ومنظومة الإعدادات (المرحلة C).
 * بتشتغل على داتابيز مهاجَرة + seeded (الموقع ديناميكي بالكامل دلوقتي).
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // كاش الإعدادات static — بنمسحه بين الاختبارات عشان مايتسربش.
        Settings::flush();

        $this->seed();
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(config('site.name'));
    }

    public function test_setting_change_reflects_on_home_immediately(): void
    {
        $unique = 'شعار-اختبار-' . uniqid();

        // الشعار (tagline) بيظهر في الفوتر — تعديله من الإعدادات لازم يبان فوراً.
        Settings::set('tagline', $unique, 'company');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee($unique);
    }

    public function test_announcement_bar_is_no_longer_rendered(): void
    {
        $unique = 'خصم-اختبار-' . uniqid();
        Settings::set('announcement_enabled', true, 'home');
        Settings::set('announcement_text', $unique, 'home');

        $this->get('/')->assertOk()->assertDontSee($unique);
    }

    public function test_missing_setting_falls_back_to_config(): void
    {
        // مفيش سجل phone في settings => بترجع قيمة config.
        \App\Models\Setting::query()->where('key', 'phone')->delete();
        Settings::flush();

        $this->assertSame(config('site.phone'), Settings::get('phone'));
    }
}
