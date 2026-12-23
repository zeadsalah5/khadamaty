<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** khadamaty:convert-blog-images: بيحوّل الغلاف لـ WebP ويحدّث cover والروابط في المتن، ومابيلمسش updated_at. */
class ConvertBlogImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_converts_covers_and_body_references(): void
    {
        Storage::fake('blog');
        Storage::disk('blog')->put('old.jpg', UploadedFile::fake()->image('old.jpg', 2000, 1125)->getContent());

        $cat = PostCategory::query()->create(['slug' => 'faults', 'name_ar' => 'أعطال']);
        $post = new Post();
        $post->forceFill(['slug' => 'p1', 'title_ar' => 'م', 'excerpt' => 'x', 'category_id' => $cat->id,
            'cover' => 'old.jpg', 'body' => "نص\n\n![صورة](/images/blog/old.jpg)", 'is_published' => true,
            'published_at' => now(), 'content_status' => 'ready'])->saveQuietly();
        $stamp = DB::table('posts')->where('id', $post->id)->value('updated_at');

        $this->artisan('khadamaty:convert-blog-images', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame('old.jpg', $post->fresh()->cover); // dry-run مابيغيّرش حاجة

        $this->artisan('khadamaty:convert-blog-images')->assertSuccessful();

        $post->refresh();
        $this->assertSame('old.webp', $post->cover);
        $this->assertStringContainsString('/images/blog/old.webp', $post->body);
        $this->assertStringNotContainsString('old.jpg', $post->body);
        Storage::disk('blog')->assertExists('old.webp');
        Storage::disk('blog')->assertExists('old.jpg'); // الأصل محفوظ
        $this->assertSame($stamp, DB::table('posts')->where('id', $post->id)->value('updated_at'));

        [$w] = getimagesize(Storage::disk('blog')->path('old.webp'));
        $this->assertSame(1600, $w); // اتصغّرت لأقصى عرض

        // مرة تانية: مفيش حاجة تتحوّل.
        $this->artisan('khadamaty:convert-blog-images')->expectsOutputToContain('اتحوّلت: 0')->assertSuccessful();
    }
}
