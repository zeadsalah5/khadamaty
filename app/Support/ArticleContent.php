<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * معالجة متن المقال (Markdown):
 *  - يحوّله لـ HTML آمن (الـ HTML الخام بيتهرّب — المصدر Markdown بس).
 *  - يحقن id على كل <h2> (section-1, section-2, ...) لبناء فهرس محتويات.
 *  - يستخرج فهرس المحتويات (نص العنوان + id) من عناوين H2.
 *  - يحسب وقت القراءة التقريبي من عدد الكلمات.
 *
 * بيستخدم league/commonmark المدمج في الفريمورك عن طريق Str::markdown().
 */
class ArticleContent
{
    /** @param list<array{id:string,text:string}> $toc */
    public function __construct(
        public readonly string $html,
        public readonly array $toc,
        public readonly int $readingMinutes,
    ) {}

    public static function fromMarkdown(string $markdown): self
    {
        $markdown = trim($markdown);

        if ($markdown === '') {
            return new self('', [], 1);
        }

        // جدول مكتوب لازق في فقرة (من غير سطر فاضي قبله) مابيتعرفش كجدول في GFM —
        // بنضيف السطر الفاضي تلقائياً قبل أول صف «| … |» عشان الجدول يتعرض جدول حقيقي.
        $markdown = str_replace("\r\n", "\n", $markdown);
        $markdown = preg_replace('/^([^|\n][^\n]*)\n(\|[^\n]*\|[ \t]*\n\|[ \t:|-]+\|)/m', "$1\n\n$2", $markdown);

        // الافتراضي في league/commonmark هو html_input=allow + allow_unsafe_links=true،
        // يعني الـ HTML الخام (<script>، <img onerror>...) وروابط javascript: بتتعرض زي ما هي.
        // بنمرّر options صريحة عشان الـ HTML الخام يتشال والروابط الخطرة تتمنع — المصدر Markdown بس.
        // + امتدادات GFM: الجداول (مقارنات) وقوائم المهام (قوائم التحقّق [ ]).
        $html = Str::markdown($markdown, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ], [
            new \League\CommonMark\Extension\Table\TableExtension(),
            new \League\CommonMark\Extension\TaskList\TaskListExtension(),
        ]);

        [$html, $toc] = self::injectHeadingIds($html);
        $html = self::enhanceImages($html);

        return new self($html, $toc, self::readingMinutes($html));
    }

    /**
     * يحقن id تسلسلي على كل <h2> ويرجّع [html المعدّل, فهرس المحتويات].
     *
     * @return array{0:string,1:list<array{id:string,text:string}>}
     */
    protected static function injectHeadingIds(string $html): array
    {
        $toc = [];
        $i = 0;

        $html = preg_replace_callback(
            '/<h2\b([^>]*)>(.*?)<\/h2>/is',
            function (array $m) use (&$toc, &$i) {
                $i++;
                $id = 'section-'.$i;
                $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
                $toc[] = ['id' => $id, 'text' => $text];

                return '<h2 id="'.$id.'"'.$m[1].'>'.$m[2].'</h2>';
            },
            $html
        );

        return [$html, $toc];
    }

    /**
     * صور المتن (Markdown): loading="lazy" + decoding="async" (دايماً تحت أول شاشة)،
     * وwidth/height من الملف نفسه لو الصورة على الموقع — عشان مفيش layout shift.
     */
    protected static function enhanceImages(string $html): string
    {
        return preg_replace_callback('/<img\b([^>]*?)\s*\/?>/i', function (array $m) {
            $attrs = $m[1];

            if (! preg_match('/\sloading=/i', $attrs)) {
                $attrs .= ' loading="lazy"';
            }
            if (! preg_match('/\sdecoding=/i', $attrs)) {
                $attrs .= ' decoding="async"';
            }
            if (! preg_match('/\swidth=/i', $attrs) && preg_match('/\ssrc="([^"]+)"/i', $attrs, $src)
                && ($size = self::localImageSize($src[1]))) {
                $attrs .= ' width="'.$size[0].'" height="'.$size[1].'"';
            }

            return '<img'.$attrs.' />';
        }, $html) ?? $html;
    }

    /** أبعاد صورة محلية (/images/...) من public — null لو مش محلية أو مش موجودة. */
    protected static function localImageSize(string $src): ?array
    {
        static $cache = [];

        $path = parse_url($src, PHP_URL_PATH) ?: '';
        $host = parse_url($src, PHP_URL_HOST);
        if (($host && $host !== parse_url((string) config('app.url'), PHP_URL_HOST)) || ! str_starts_with($path, '/images/')) {
            return null;
        }

        if (! array_key_exists($path, $cache)) {
            $file = public_path(ltrim(rawurldecode($path), '/'));
            $info = (is_file($file) && str_starts_with(realpath($file) ?: '', realpath(public_path('images')) ?: '#'))
                ? @getimagesize($file) : false;
            $cache[$path] = $info ? [(int) $info[0], (int) $info[1]] : null;
        }

        return $cache[$path];
    }

    /** وقت القراءة بالدقايق (≈ 200 كلمة/دقيقة، الحد الأدنى دقيقة). */
    protected static function readingMinutes(string $html): int
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);

        return max(1, (int) ceil($words / 200));
    }
}
