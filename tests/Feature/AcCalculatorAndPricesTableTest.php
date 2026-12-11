<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Support\AcCalculator;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * الحاسبة لازم تقترح بس القدرات اللي في سلم الأسعار (1.5 / 2.25 / 3 / 5 حصان) بمعامل 800 BTU/م²،
 * والبيانات بتتطبع في الصفحة (مش ثابتة في الـ JS). وجدول الأسعار بيعرض عمود المدة على كل المقاسات.
 */
class AcCalculatorAndPricesTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    public function test_default_calculator_matches_price_ladder(): void
    {
        $data = AcCalculator::data();

        $this->assertSame(800, $data['btuPerM2']);
        $this->assertSame([12000, 18000, 24000, 36000], array_column($data['sizes'], 'btu'));
        $this->assertSame(['١.٥ حصان', '٢.٢٥ حصان', '٣ حصان', '٥ حصان'], array_column($data['sizes'], 'label'));
        $this->assertSame('أكتر من ٥ حصان', $data['overLabel']);
        $this->assertSame(
            ['حتى ١٥ م²', '١٦ – ٢٢ م²', '٢٣ – ٣٠ م²', '٣١ – ٤٥ م²'],
            array_column($data['guide'], 'area')
        );
    }

    public function test_calculator_page_prints_config_without_removed_tiers(): void
    {
        $html = $this->get('/ac-calculator')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-ac-config="[^"]*btuPerM2&quot;:800/', $html);
        $this->assertStringNotContainsString('9000', $html);
        $this->assertStringNotContainsString('30000', $html);
        $this->assertStringNotContainsString('٤ حصان', $html);
        $this->assertStringNotContainsString('١ حصان<', $html);
        // الدليل بلوكات نص (مش جدول): اللابل بخط عريض وتحته القدرة.
        $this->assertStringContainsString('<strong>٣١ – ٤٥ م²</strong><br>القدرة المقترحة: ٥ حصان', $html);
        $this->assertStringContainsString('<strong>حتى ١٥ م²</strong><br>القدرة المقترحة: ١.٥ حصان', $html);
        $this->assertStringNotContainsString('مساحة الغرفة التقريبية', $html);
        $this->assertSame(4, substr_count($html, 'data-ac-guide'));
    }

    public function test_dashboard_sizes_override_config_and_are_sorted(): void
    {
        Settings::set('ac_calc_btu_per_m2', 700, 'calculator');
        Settings::set('ac_calc_sizes', [
            ['hp' => '3', 'btu' => 24000],
            ['hp' => '1.5', 'btu' => 12000],
            ['hp' => '', 'btu' => 18000],      // ناقص ← بيتشال
            ['hp' => 'x', 'btu' => 100],       // رقم غير منطقي ← بيتشال
        ], 'calculator');

        $data = AcCalculator::data();
        $this->assertSame(700, $data['btuPerM2']);
        $this->assertSame([12000, 24000], array_column($data['sizes'], 'btu'));

        Settings::set('ac_calc_sizes', [], 'calculator');
        $this->assertSame([12000, 18000, 24000, 36000], array_column(AcCalculator::data()['sizes'], 'btu'));
    }

    public function test_admin_settings_page_shows_calculator_tab(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/manage-site-settings')
            ->assertOk()
            ->assertSee('حاسبة التكييف')
            ->assertSee('الحِمل لكل متر مربع (BTU)');
    }

    public function test_prices_table_shows_duration_on_all_screens(): void
    {
        $service = Service::firstOrFail();
        DB::table('services')->where('id', $service->id)->update([
            'is_published'  => true,
            'price_note'    => 'سعر تجريبي للاختبار',
            'duration_note' => 'مدة تجريبية للاختبار',
        ]);
        Cache::flush();

        $html = $this->get('/prices')->assertOk()->getContent();

        $this->assertStringContainsString('مدة تجريبية للاختبار', $html);
        $this->assertStringContainsString('المدة التقريبية: ', $html);
        // مفيش عمود متخبّي على الموبايل.
        $this->assertStringNotContainsString('hidden sm:table-cell', $html);
    }
}
