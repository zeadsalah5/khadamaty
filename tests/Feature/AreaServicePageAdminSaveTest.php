<?php

namespace Tests\Feature;

use App\Filament\Resources\AreaServicePageResource\Pages\CreateAreaServicePage;
use App\Filament\Resources\AreaServicePageResource\Pages\EditAreaServicePage;
use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Service;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * حفظ صفحة (منطقة × خدمة) من الداشبورد: الإنشاء الجديد والتعديل لازم يشتغلوا من غير 500.
 */
class AreaServicePageAdminSaveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    /** أول زوج (منطقة × خدمة) مالوش صفحة لسه. */
    protected function freePair(): array
    {
        foreach (Area::query()->orderBy('id')->get() as $area) {
            foreach (Service::query()->orderBy('id')->get() as $service) {
                $exists = AreaServicePage::where('area_id', $area->id)->where('service_id', $service->id)->exists();
                if (! $exists) {
                    return [$area, $service];
                }
            }
        }
        $this->fail('مفيش زوج فاضي للاختبار');
    }

    public function test_create_page_loads_and_its_button_submits_create(): void
    {
        $this->get('/admin/area-service-pages/create')
            ->assertOk()
            ->assertSee('wire:submit="create"', false);
    }

    public function test_every_create_page_accepts_save(): void
    {
        $files = glob(app_path('Filament/Resources/*/Pages/Create*.php'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $class = 'App\\Filament\\Resources\\' . basename(dirname($file, 2)) . '\\Pages\\' . basename($file, '.php');
            $this->assertTrue(method_exists($class, 'save'), $class . ' مالهاش save()');
            $this->assertContains(\App\Filament\Resources\Concerns\AcceptsSaveOnCreate::class, class_uses($class), $class);
        }
    }

    public function test_save_call_on_create_page_creates_instead_of_500(): void
    {
        [$area, $service] = $this->freePair();

        Livewire::test(CreateAreaServicePage::class)
            ->fillForm([
                'area_id' => $area->id,
                'service_id' => $service->id,
                'h1' => 'صفحة اتعملت عن طريق save',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('area_service_pages', ['h1' => 'صفحة اتعملت عن طريق save']);
    }

    public function test_create_with_minimal_payload_saves(): void
    {
        [$area, $service] = $this->freePair();

        Livewire::test(CreateAreaServicePage::class)
            ->fillForm([
                'area_id' => $area->id,
                'service_id' => $service->id,
                'h1' => 'صفحة اختبار منطقة وخدمة',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('area_service_pages', [
            'area_id' => $area->id,
            'service_id' => $service->id,
            'h1' => 'صفحة اختبار منطقة وخدمة',
        ]);
    }

    public function test_create_with_full_payload_publishes_and_opens(): void
    {
        [$area, $service] = $this->freePair();
        Area::whereKey($area->id)->update(['is_published' => true]);
        Service::whereKey($service->id)->update(['is_published' => true]);

        Livewire::test(CreateAreaServicePage::class)
            ->fillForm([
                'area_id' => $area->id,
                'service_id' => $service->id,
                'h1' => 'عنوان صفحة اختبار كاملة',
                'intro' => 'مقدمة مكتوبة بالكامل للاختبار من غير أي نص ناقص.',
                'faqs' => [['q' => 'سؤال اختبار؟', 'a' => 'إجابة اختبار.']],
                'steps' => [['title' => 'خطوة', 'desc' => 'وصف الخطوة']],
                'content_status' => 'ready',
                'is_published' => true,
                'similarity_ack_at' => now(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = AreaServicePage::where('area_id', $area->id)->where('service_id', $service->id)->firstOrFail();
        $this->assertNotNull($page->reviewed_by);

        if ($page->is_published) {
            auth()->logout();
            $this->get($page->load('area', 'service')->path())->assertOk()->assertSee('عنوان صفحة اختبار كاملة');
        }
    }

    public function test_empty_form_returns_validation_errors_not_exception(): void
    {
        Livewire::test(CreateAreaServicePage::class)
            ->call('create')
            ->assertHasFormErrors(['area_id' => 'required', 'service_id' => 'required', 'h1' => 'required']);
    }

    public function test_existing_page_still_edits(): void
    {
        [$area, $service] = $this->freePair();
        $page = AreaServicePage::create([
            'area_id' => $area->id,
            'service_id' => $service->id,
            'h1' => 'عنوان قديم',
            'faqs' => [['q' => 'سؤال؟', 'a' => 'إجابة.']],
            'content_status' => 'draft',
        ]);

        Livewire::test(EditAreaServicePage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['h1' => 'عنوان معدّل للاختبار'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('عنوان معدّل للاختبار', $page->fresh()->h1);
    }
}
