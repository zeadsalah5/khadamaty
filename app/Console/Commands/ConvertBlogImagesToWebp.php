<?php

namespace App\Console\Commands;

use App\Support\ContentCache;
use App\Support\ImageUploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * تحويل صور المقالات القديمة (jpg/png في public/images/blog) لـ WebP جودة 82، وتحديث كل المراجع:
 * - posts.cover
 * - أي رابط /images/blog/{الاسم} جوّه متن المقالات (posts.body)
 *
 * الأصل مابيتمسحش (احتياطي). التحديث بيتم بـ DB مباشرة عشان updated_at وcontent_updated_at مايتحرّكوش
 * (ده تغيير صيغة، مش تعديل محتوى)، وبعدها الكاش بيتمسح.
 */
class ConvertBlogImagesToWebp extends Command
{
    protected $signature = 'khadamaty:convert-blog-images
        {--limit=0 : عدد الصور اللي تتحوّل (0 = الكل)}
        {--dry-run : اعرض اللي هيتعمل من غير تحويل أو حفظ}';

    protected $description = 'تحويل صور المقالات القديمة لـ WebP وتحديث مراجعها في المقالات';

    public function handle(): int
    {
        $disk = Storage::disk('blog');
        $limit = max(0, (int) $this->option('limit'));
        $dry = (bool) $this->option('dry-run');

        $covers = DB::table('posts')->whereNotNull('cover')->where('cover', '!=', '')
            ->pluck('cover')->unique()
            ->filter(fn ($c) => preg_match('/\.(jpe?g|png)$/i', $c))
            ->values();

        if ($limit) {
            $covers = $covers->take($limit);
        }

        $done = 0; $missing = 0; $failed = 0; $before = 0; $after = 0;

        foreach ($covers as $old) {
            if (! $disk->exists($old)) {
                $this->warn("مش موجودة على القرص: {$old}");
                $missing++;
                continue;
            }

            if ($dry) {
                $this->line("هتتحوّل: {$old}");
                $done++;
                continue;
            }

            $new = ImageUploads::convertExistingToWebp('blog', $old);
            if (! $new) {
                $this->error("فشل التحويل: {$old}");
                $failed++;
                continue;
            }

            $before += $disk->size($old);
            $after += $disk->size($new);

            DB::transaction(function () use ($old, $new) {
                DB::table('posts')->where('cover', $old)->update(['cover' => $new]);

                DB::table('posts')->where('body', 'like', '%images/blog/' . $old . '%')->orderBy('id')
                    ->each(function ($p) use ($old, $new) {
                        DB::table('posts')->where('id', $p->id)
                            ->update(['body' => str_replace('images/blog/' . $old, 'images/blog/' . $new, $p->body)]);
                    });
            });

            $this->line("{$old} → {$new}");
            $done++;
        }

        if (! $dry && $done) {
            ContentCache::flush();
        }

        $saved = $before ? round(100 - ($after / $before * 100)) : 0;
        $this->info(($dry ? 'هتتحوّل' : 'اتحوّلت') . ": {$done} — مش موجودة: {$missing} — فشلت: {$failed}"
            . ($dry ? '' : ' — الحجم: ' . round($before / 1024) . ' KB → ' . round($after / 1024) . " KB (وفّر {$saved}%)"));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
