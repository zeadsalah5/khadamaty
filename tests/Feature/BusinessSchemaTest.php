<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ContentCache;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * كيان النشاط في الـ structured data + إشارة التحديث الحقيقية.
 *
 * القاعدة: Organization و HVACBusiness كيان واحد (نفس الـ @id)، والحقول
 * الاختيارية (العنوان/المواعيد/نطاق الأسعار/اللوجو/الكاتب) مابتتطبعش
 * غير لما تتملّى من الداشبورد — مفيش قيم وهمية.
 */
class BusinessSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function setSetting(string $key, mixed $value): void
    {
        Settings::set($key, $value, 'company');
        ContentCache::flush();
    }

    /** كل بلوكات JSON-LD في صفحة. */
    protected function schemaBlocks(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        preg_match_all(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            $html,
            $m
        );

        return array_map(
            fn ($json) => json_decode(html_entity_decode($json, ENT_QUOTES), true),
            $m[1]
        );
    }

    public function test_single_business_entity_with_website_publisher(): void
    {
        $blocks = $this->schemaBlocks('/');

        $biz = collect($blocks)->first(fn ($b) => in_array('HVACBusiness', (array) ($b['@type'] ?? []), true));
        $web = collect($blocks)->firstWhere('@type', 'WebSite');

        $this->assertNull(collect($blocks)->firstWhere('@type', 'Organization'), 'كيان واحد بس (HVACBusiness) من غير Organization منفصل.');
        $this->assertNotNull($biz, 'لازم يبقى فيه HVACBusiness.');
        $this->assertContains('خدماتي للتكييفات', $biz['alternateName']);
        $this->assertContains('Khadamaty AC', $biz['alternateName']);
        $this->assertStringNotContainsString('خدماتي — خدماتي', $biz['description']);
        $this->assertSame($biz['@id'], $web['publisher']['@id'], 'الموقع لازم يبقى تبع نفس الكيان.');
    }

    public function test_optional_business_fields_are_omitted_until_filled(): void
    {
        $biz = collect($this->schemaBlocks('/'))->first(fn ($b) => in_array('HVACBusiness', (array) ($b['@type'] ?? []), true));

        $this->assertArrayNotHasKey('addressLocality', $biz['address'], 'من غير مدينة متسجّلة مفيش عنوان تفصيلي (نشاط بيخدم مناطق).');
        $this->assertSame('EG', $biz['address']['addressCountry']);
        $this->assertArrayNotHasKey('priceRange', $biz);
        $this->assertArrayNotHasKey('openingHoursSpecification', $biz);
    }

    public function test_filled_business_fields_appear_in_schema(): void
    {
        $this->setSetting('price_range', '٢٠٠–١٥٠٠ ج');
        $this->setSetting('address_locality', 'مدينة نصر');
        $this->setSetting('address_region', 'القاهرة');
        $this->setSetting('opening_hours', [
            ['days' => ['Saturday', 'Sunday'], 'opens' => '09:00', 'closes' => '21:00'],
            ['days' => [], 'opens' => '', 'closes' => ''], // سطر ناقص => بيتشال
        ]);

        $biz = collect($this->schemaBlocks('/'))->first(fn ($b) => in_array('HVACBusiness', (array) ($b['@type'] ?? []), true));

        $this->assertSame('٢٠٠–١٥٠٠ ج', $biz['priceRange']);
        $this->assertSame('مدينة نصر', $biz['address']['addressLocality']);
        $this->assertSame('EG', $biz['address']['addressCountry']);
        $this->assertCount(1, $biz['openingHoursSpecification']);
        $this->assertSame(['Saturday', 'Sunday'], $biz['openingHoursSpecification'][0]['dayOfWeek']);
    }

    public function test_article_author_becomes_a_person_when_set(): void
    {
        $post = Post::query()->where('is_published', true)->firstOrFail();

        $before = collect($this->schemaBlocks('/blog/' . $post->slug))->firstWhere('@type', 'BlogPosting');
        $this->assertSame('Organization', $before['author']['@type']);

        $this->setSetting('author_name', 'محمود السيد');
        $this->setSetting('author_role', 'مشرف صيانة تكييفات');

        $after = collect($this->schemaBlocks('/blog/' . $post->slug))->firstWhere('@type', 'BlogPosting');

        $this->assertSame('Person', $after['author']['@type']);
        $this->assertSame('محمود السيد', $after['author']['name']);
        $this->assertSame('مشرف صيانة تكييفات', $after['author']['jobTitle']);
    }

    public function test_content_updated_at_only_moves_on_real_content_change(): void
    {
        $post = Post::query()->where('is_published', true)->firstOrFail();
        $post->forceFill(['content_updated_at' => now()->subMonths(3)])->saveQuietly();

        $stamp = $post->fresh()->content_updated_at;

        // حفظ من غير تغيير محتوى (حالة المراجعة مثلاً) مالوش علاقة بالتاريخ.
        $post->update(['content_status' => 'ready']);
        $this->assertTrue($stamp->equalTo($post->fresh()->content_updated_at),
            'الحفظ العادي مالازمش يحرّك تاريخ تحديث المحتوى.');

        // تعديل المتن = تحديث حقيقي.
        $post->update(['body' => $post->body . "\n\nفقرة جديدة عن غسيل التكييف."]);
        $this->assertTrue($post->fresh()->content_updated_at->greaterThan($stamp),
            'تعديل المتن لازم يحرّك تاريخ تحديث المحتوى.');
    }

    public function test_blog_sitemap_lastmod_follows_content_updates(): void
    {
        $stamp = now()->subYear()->startOfMinute();
        Post::query()->update(["content_updated_at" => $stamp]);

        $xml = $this->get('/sitemap-blog.xml')->assertOk()->getContent();

        $this->assertStringContainsString($stamp->toAtomString(), $xml,
            'lastmod بتاع المقالات لازم يطلع من content_updated_at.');
    }
}
