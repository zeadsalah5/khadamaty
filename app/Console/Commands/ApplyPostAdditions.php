<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\ContentCache;
use Illuminate\Console\Command;

/**
 * بيزوّد أقسام جديدة لمتن المقالات من post_additions.php (توسيع المقالات القصيرة)
 * من غير ما يلمس المكتوب: الإضافة بتدخل قبل قسم «## احجز…» الأخير لو موجود، وإلا في الآخر.
 * Idempotent: لو أول عنوان في الإضافة موجود في المتن، المقال بيتساب.
 */
class ApplyPostAdditions extends Command
{
    protected $signature = 'khadamaty:post-additions';

    protected $description = 'توسيع المقالات القصيرة بأقسام إضافية (مرة واحدة لكل مقال)';

    public function handle(): int
    {
        $data = require database_path('seeders/data/post_additions.php');
        $done = $skipped = $missing = 0;

        foreach ($data as $slug => $md) {
            $post = Post::withoutGlobalScopes()->where('slug', $slug)->first();
            if (! $post) {
                $missing++;
                continue;
            }

            $md = trim($md);
            preg_match('/^##\s+.+$/mu', $md, $first);
            $body = (string) $post->body;
            if ($first && str_contains($body, trim($first[0]))) {
                $skipped++;
                continue;
            }

            $fill = ['body' => self::insert($body, $md)];
            if (Post::supportsContentTimestamp()) {
                $fill['content_updated_at'] = now(); // تعديل محتوى حقيقي => dateModified/lastmod
            }
            $post->forceFill($fill)->saveQuietly();
            $done++;
        }

        ContentCache::flush();
        $this->info("اتوسّع {$done} · موجود قبل كده {$skipped} · مش موجود {$missing}");

        return self::SUCCESS;
    }

    public static function insert(string $body, string $addition): string
    {
        if (preg_match_all('/^##\s+(احجز|اطلب|اتصل)[^\n]*$/mu', $body, $m, PREG_OFFSET_CAPTURE)) {
            $pos = end($m[0])[1];

            return rtrim(substr($body, 0, $pos))."\n\n".$addition."\n\n".substr($body, $pos);
        }

        return rtrim($body)."\n\n".$addition."\n";
    }
}
