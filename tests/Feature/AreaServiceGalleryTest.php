<?php

namespace Tests\Feature;

use App\Models\AreaServicePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaServiceGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function page(): AreaServicePage
    {
        $this->seed();
        $this->artisan('khadamaty:publish-content', ['type' => 'area-service', 'key' => 'heliopolis|ac-maintenance', '--ack-similarity' => true]);

        $page = AreaServicePage::withoutGlobalScopes()->with(['area', 'service'])->firstOrFail();
        $page->forceFill(['is_published' => true, 'published_at' => now()->subDay()])->saveQuietly();
        $page->area->forceFill(['is_published' => true, 'published_at' => now()->subDay()])->saveQuietly();
        $page->service->forceFill(['is_published' => true, 'published_at' => now()->subDay()])->saveQuietly();

        return $page->fresh(['area', 'service']);
    }

    public function test_page_image_renders_with_alt(): void
    {
        $page = $this->page();
        $page->forceFill(['image' => 'test.webp', 'image_alt' => 'فني بيغسل تكييف'])->saveQuietly();
        \App\Support\ContentCache::flush();

        $this->get($page->path())->assertOk()
            ->assertSee('images/area-services/test.webp', false)
            ->assertSee('alt="فني بيغسل تكييف"', false);
    }

    public function test_admin_edit_form_has_image_field(): void
    {
        $page = $this->page();
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(\App\Filament\Resources\AreaServicePageResource::getUrl('edit', ['record' => $page->getKey()]))
            ->assertOk()->assertSee('صورة الصفحة');
    }
}
