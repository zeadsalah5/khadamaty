<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\IndexNow;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** IndexNow: ملف المفتاح، والإرسال بعد حفظ صفحة منشورة، ووسم تحقق Bing. */
class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    private string $key = '0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('indexnow_key', $this->key, 'seo');
        Settings::set('indexnow_enabled', true, 'seo');
    }

    private function makePost(bool $published): Post
    {
        $cat = PostCategory::query()->create(['slug' => 'faults', 'name_ar' => 'أعطال']);
        $post = new Post();
        $post->forceFill([
            'slug' => 'test-post', 'title_ar' => 'مقالة', 'excerpt' => 'x', 'body' => 'x',
            'category_id' => $cat->id, 'is_published' => $published, 'published_at' => now(),
            'content_status' => 'ready', 'reviewed_by' => null,
        ])->saveQuietly();

        return $post;
    }

    public function test_key_file_serves_only_the_current_key(): void
    {
        $this->get('/' . $this->key . '.txt')->assertOk()->assertSee($this->key, false)
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->get('/ffffffffffffffffffffffffffffffff.txt')->assertNotFound();
    }

    public function test_saving_a_published_post_submits_its_url_after_the_response(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
        config(['site.canonical_host' => 'example.test']);
        $this->app['env'] = 'production';

        $post = $this->makePost(true);
        $post->title_ar = 'مقالة معدّلة';
        $post->save();

        Http::assertNothingSent(); // لسه: بيتبعت بعد الرد
        $this->app->terminate();

        Http::assertSent(fn ($r) => $r->url() === IndexNow::ENDPOINT
            && $r['host'] === 'example.test'
            && $r['key'] === $this->key
            && $r['keyLocation'] === 'https://example.test/' . $this->key . '.txt'
            && $r['urlList'] === ['https://example.test/blog/test-post']);
    }

    public function test_drafts_and_non_production_send_nothing(): void
    {
        Http::fake();

        $this->app['env'] = 'production';
        $draft = $this->makePost(false);
        $draft->title_ar = 'مسودة';
        $draft->save();
        $this->app->terminate();
        Http::assertNothingSent();

        $this->app['env'] = 'testing';
        $draft->forceFill(['is_published' => true])->save();
        $this->app->terminate();
        Http::assertNothingSent();
    }

    public function test_unpublishing_a_post_submits_its_url(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        config(['site.canonical_host' => 'example.test']);
        $this->app['env'] = 'production';

        $post = $this->makePost(true);
        $post->is_published = false;
        $post->save();
        $this->app->terminate();

        Http::assertSent(fn ($r) => $r['urlList'] === ['https://example.test/blog/test-post']);
    }

    public function test_bing_verification_meta_is_rendered_only_when_valid(): void
    {
        $this->assertStringNotContainsString('msvalidate.01', $this->get('/')->getContent());

        Settings::set('bing_site_verification', 'ABC123def', 'seo');
        $this->assertStringContainsString('<meta name="msvalidate.01" content="ABC123def">', $this->get('/')->getContent());

        Settings::set('bing_site_verification', '"><script>', 'seo');
        $this->assertStringNotContainsString('msvalidate.01', $this->get('/')->getContent());
    }

    public function test_settings_page_shows_indexnow_and_bing_fields(): void
    {
        $this->actingAs(\App\Models\User::factory()->create(['role' => 'admin']));

        \Livewire\Livewire::test(\App\Filament\Pages\ManageSiteSettings::class)
            ->assertOk()
            ->assertSee('IndexNow مفعّل')
            ->assertSee('Bing Webmaster')
            ->assertSee('/' . $this->key . '.txt')
            ->set('data.bing_site_verification', 'XYZ789')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('XYZ789', Settings::get('bing_site_verification'));
        $this->assertTrue((bool) Settings::get('indexnow_enabled'));
        $this->assertSame($this->key, IndexNow::key()); // الحفظ مابيلمسش المفتاح
    }
}
