<?php

namespace App\Support\Search;

/**
 * تطبيع النص العربي للبحث: نفس الدالة بتتطبّق على المحتوى وعلى كلام الزائر،
 * فـ «إصلاح» = «اصلاح» و«ثلاجة» = «ثلاجه» و«مُكيّف» = «مكيف» و«٣» = «3».
 */
class ArabicText
{
    /** كلمات ربط شائعة (بصيغتها بعد التطبيع) بتتشال من الاستعلام (لو فضل غيرها). */
    public const STOPWORDS = [
        'في', 'من', 'علي', 'عن', 'الي', 'مع', 'او', 'يا', 'ده', 'دي', 'اللي', 'التي', 'الذي',
        'هو', 'هي', 'انا', 'عايز', 'عاوز', 'محتاج', 'ازاي', 'لو', 'بس', 'كده', 'مش', 'ال',
    ];

    /** بوادئ التعريف/الجر الملتصقة بالكلمة (الأطول الأول). */
    protected const PREFIXES = ['وال', 'بال', 'كال', 'فال', 'لل', 'ال'];

    /** حروف عطف/جر ممكن تلزق في أول الكلمة («وتركيب»، «بفريون»). */
    public const CLITICS = ['و', 'ب', 'ل', 'ف', 'ك'];

    /** تطبيع كامل: حروف صغيرة + بدون تشكيل/تطويل + توحيد الهمزات والتاء المربوطة والياء + أرقام لاتيني. */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        // التشكيل + علامات القرآن + التطويل (ـ).
        $text = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $text) ?? $text;

        $text = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي', 'ی' => 'ي', 'ک' => 'ك',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // أي حاجة مش حرف أو رقم => مسافة.
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /** كلمات مطبّعة (من غير تجذيع). */
    public static function words(string $text): array
    {
        $n = static::normalize($text);

        return $n === '' ? [] : explode(' ', $n);
    }

    /** تجذيع خفيف (light stemming): شيل «ال» وأخواتها و«ات»/«ه» في الآخر. */
    public static function stem(string $word): string
    {
        if (! preg_match('/\p{Arabic}/u', $word)) {
            return $word; // كلمات لاتيني (lg, samsung) وأرقام زي ما هي
        }

        foreach (self::PREFIXES as $p) {
            if (str_starts_with($word, $p) && mb_strlen($word) - mb_strlen($p) >= 2) {
                $word = mb_substr($word, mb_strlen($p));
                break;
            }
        }

        $len = mb_strlen($word);
        if ($len >= 5 && str_ends_with($word, 'ات')) {
            $word = mb_substr($word, 0, $len - 2);
        } elseif ($len >= 4 && str_ends_with($word, 'ه')) {
            $word = mb_substr($word, 0, $len - 1);
        }

        return $word;
    }

    /** الكلمات كجذور (للفهرسة). */
    public static function terms(string $text): array
    {
        return array_map([static::class, 'stem'], static::words($text));
    }

    /** جذور استعلام الزائر: من غير كلمات الربط والحروف المفردة، وبحد أقصى 8. */
    public static function queryTerms(string $query): array
    {
        $words = static::words(mb_substr($query, 0, 100));
        $kept = array_values(array_filter($words, fn ($w) => ! in_array($w, self::STOPWORDS, true) && mb_strlen($w) >= 2));
        if ($kept === []) {
            $kept = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 2));
        }

        return array_slice(array_values(array_unique(array_map([static::class, 'stem'], $kept))), 0, 8);
    }

    /** مسافة Levenshtein على الحروف (مش البايتات) مع قطع بدري لو عدّت الحد. */
    public static function distance(string $a, string $b, int $max): int
    {
        if ($a === $b) {
            return 0;
        }
        $x = mb_str_split($a);
        $y = mb_str_split($b);
        $n = count($x);
        $m = count($y);
        if (abs($n - $m) > $max) {
            return $max + 1;
        }

        $prev = range(0, $m);
        for ($i = 1; $i <= $n; $i++) {
            $cur = [$i];
            $rowMin = $i;
            for ($j = 1; $j <= $m; $j++) {
                $cost = $x[$i - 1] === $y[$j - 1] ? 0 : 1;
                $cur[$j] = min($prev[$j] + 1, $cur[$j - 1] + 1, $prev[$j - 1] + $cost);
                $rowMin = min($rowMin, $cur[$j]);
            }
            if ($rowMin > $max) {
                return $max + 1;
            }
            $prev = $cur;
        }

        return $prev[$m];
    }
}
