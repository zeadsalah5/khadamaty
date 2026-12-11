<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * صفحة المشروع: لينك الخدمة المربوطة في بلوك «عايز خدمة زي دي؟» + alt لكل صورة بـ fallback لعنوان المشروع.
 */
class ProjectServiceAndAltTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->seed();
        Cache::flush();
    }

    protected function project(array $attrs = []): Project
    {
        return Project::create(array_merge([
            'slug' => 'test-project-' . uniqid(),
            'title' => 'دكتات لولبية في سقف مفتوح',
            'is_published' => true,
        ], $attrs));
    }

    public function test_linked_service_renders_link_in_cta_block(): void
    {
        $service = Service::query()->firstOrFail();
        Service::whereKey($service->id)->update(['is_published' => true]);
        $p = $this->project(['service_id' => $service->id]);

        $this->get('/portfolio/' . $p->slug)
            ->assertOk()
            ->assertSee('عايز خدمة زي دي؟')
            ->assertSee('href="' . url('/services/' . $service->slug) . '" data-project-service', false);
    }

    public function test_project_without_service_keeps_block_without_link(): void
    {
        $p = $this->project();

        $this->get('/portfolio/' . $p->slug)
            ->assertOk()
            ->assertSee('عايز خدمة زي دي؟')
            ->assertDontSee('data-project-service', false);
    }

    public function test_unpublished_service_is_not_linked(): void
    {
        $service = Service::query()->firstOrFail();
        Service::whereKey($service->id)->update(['is_published' => false]);
        $p = $this->project(['service_id' => $service->id]);

        $this->get('/portfolio/' . $p->slug)->assertOk()->assertDontSee('data-project-service', false);
    }

    public function test_cover_and_gallery_alts_with_title_fallback(): void
    {
        $p = $this->project([
            'cover' => 'cover.webp',
            'cover_alt' => 'فني بيركّب دكت لولبي في سقف مفتوح',
            'gallery' => [
                ['image' => 'g1.webp', 'alt' => 'الدكت بعد التركيب'],
                ['image' => 'g2.webp', 'alt' => null],
            ],
        ]);

        $html = $this->get('/portfolio/' . $p->slug)->assertOk()->getContent();
        $this->assertStringContainsString('alt="فني بيركّب دكت لولبي في سقف مفتوح"', $html);
        $this->assertStringContainsString('alt="الدكت بعد التركيب"', $html);
        $this->assertStringContainsString('alt="دكتات لولبية في سقف مفتوح — صورة 2"', $html);

        // images القديم بيفضل متزامن مع المعرض.
        $this->assertSame(['g1.webp', 'g2.webp'], $p->fresh()->images);
    }

    public function test_old_project_without_new_fields_still_renders_as_before(): void
    {
        // سجل قديم: images بس، من غير gallery/alt/service.
        $p = $this->project(['cover' => 'old-cover.webp', 'images' => ['old1.webp']]);
        \DB::table('projects')->where('id', $p->id)->update(['gallery' => null]);

        $html = $this->get('/portfolio/' . $p->slug)->assertOk()->getContent();
        $this->assertStringContainsString('alt="دكتات لولبية في سقف مفتوح"', $html);
        $this->assertStringContainsString('alt="دكتات لولبية في سقف مفتوح — صورة 1"', $html);
        $this->assertStringContainsString('old1.webp', $html);
    }

    public function test_admin_project_edit_screen_has_new_fields(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $p = $this->project();

        $this->get(\App\Filament\Resources\ProjectResource::getUrl('edit', ['record' => $p]))
            ->assertOk()
            ->assertSee('وصف صورة الغلاف (alt)')
            ->assertSee('الخدمة');
    }
}
