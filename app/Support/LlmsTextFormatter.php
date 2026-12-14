<?php

namespace App\Support;

/**
 * تنضيف وتنسيق النصوص اللي داخلة llms.txt / llms-full.txt (معيار llmstxt.org).
 *
 * - مفيش قصّ بعدد حروف ثابت: الوصف الكامل لحد ~240 حرف، وبعدها القصّ عند آخر جملة مكتملة،
 *   وإلا عند آخر كلمة كاملة — مفيش كلمة عربية بتتقطع أبداً.
 * - HTML وMarkdown والأسطر الجديدة والمسافات الزيادة بتتشال (سطر واحد نضيف).
 * - نص اللينك [..] = عنوان الصفحة بس (~90 حرف بحد كلمة)، والوصف بعد «:» برّه الأقواس.
 * - منع التكرار: كل URL بيظهر مرة واحدة بس في الملف (seen()).
 */
class LlmsTextFormatter
{
    /** @var array<string, true> */
    protected array $seen = [];

    /** نص سطر واحد نضيف: من غير HTML/Markdown/أسطر جديدة/مسافات زيادة. */
    public static function clean(?string $text): string
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $text);   // [نص](رابط) => نص
        $text = preg_replace('/(\*\*|__|`)(.+?)\1/u', '$2', $text);         // **x** / `x` => x
        $text = preg_replace('/^\s{0,3}(#{1,6}|>|[-*+]|\d+\.)\s+/mu', '', $text); // عناوين/اقتباس/قوايم
        $text = str_replace(['[', ']'], ['(', ')'], $text);                // مايكسرش صيغة اللينك
        $text = preg_replace('/[\r\n\t]+/u', ' ', $text);

        return trim(preg_replace('/\s{2,}/u', ' ', $text));
    }

    /**
     * وصف كامل لحد $max حرف. لو أطول: القصّ عند آخر جملة مكتملة (. ؟ ! ؛) جوه الحد،
     * ولو مفيش جملة مناسبة (أقل من نص الحد) عند آخر مسافة + «…».
     */
    public static function summary(?string $text, int $max = 240): string
    {
        $text = static::clean($text);
        if ($text === '' || mb_strlen($text) <= $max) {
            return $text;
        }

        $cut = mb_substr($text, 0, $max);

        if (preg_match_all('/[.؟?!؛](?=\s|$)/u', $cut, $m, PREG_OFFSET_CAPTURE)) {
            $last = end($m[0]);
            $endChars = mb_strlen(substr($cut, 0, $last[1])) + 1;
            if ($endChars >= (int) ($max / 2)) {
                return rtrim(mb_substr($cut, 0, $endChars));
            }
        }

        return static::wordCut($text, $max) . '…';
    }

    /** عنوان اللينك: العنوان بس لحد $max حرف عند حد كلمة. */
    public static function anchor(?string $title, int $max = 90): string
    {
        $title = static::clean($title);

        return mb_strlen($title) <= $max ? $title : static::wordCut($title, $max) . '…';
    }

    /** قصّ عند آخر مسافة جوه الحد (الكلمة الأخيرة بتتشال كاملة لو هتتقطع). */
    protected static function wordCut(string $text, int $max): string
    {
        $cut = mb_substr($text, 0, $max);
        $next = mb_substr($text, $max, 1);
        if ($next !== '' && ! preg_match('/\s/u', $next)) {
            $space = mb_strrpos($cut, ' ');
            if ($space !== false && $space > 0) {
                $cut = mb_substr($cut, 0, $space);
            }
        }

        return rtrim($cut, " \t،,:;-—");
    }

    /** أول مرة الـ URL ده يظهر في الملف؟ (منع التكرار بين الأقسام) */
    public function seen(string $url): bool
    {
        $key = rtrim(strtok($url, '#'), '/');
        if (isset($this->seen[$key])) {
            return true;
        }
        $this->seen[$key] = true;

        return false;
    }

    /** سطر عنصر: - [العنوان](الرابط): الوصف — أو null لو الرابط اتكتب قبل كده. */
    public function item(?string $title, string $url, ?string $description = null, int $max = 240): ?string
    {
        if ($this->seen($url)) {
            return null;
        }

        $line = '- [' . static::anchor($title) . '](' . $url . ')';
        $desc = static::summary($description, $max);

        return $desc !== '' ? $line . ': ' . $desc : $line;
    }
}
