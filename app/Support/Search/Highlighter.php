<?php

namespace App\Support\Search;

/**
 * مقتطف النتيجة مع تمييز الكلمات المطابقة بـ <mark>.
 * الناتج HTML آمن: كل كلمة بتعدّي على e() والوسم الوحيد اللي بنضيفه هو <mark>.
 */
class Highlighter
{
    /** مقتطف حوالين أول تطابق في النص. */
    public static function snippet(string $text, array $hitTerms, int $words = 30): string
    {
        $tokens = static::split($text);
        if ($tokens === []) {
            return '';
        }

        $first = 0;
        foreach ($tokens as $i => $token) {
            if (static::isHit($token, $hitTerms)) {
                $first = $i;
                break;
            }
        }

        $start = $first < $words - 6 ? 0 : $first - 6;
        $html = static::render(array_slice($tokens, $start, $words), $hitTerms);

        return ($start > 0 ? '… ' : '') . $html . ($start + $words < count($tokens) ? ' …' : '');
    }

    /** النص كله مع تمييز المطابق. */
    public static function mark(string $text, array $hitTerms): string
    {
        return static::render(static::split($text), $hitTerms);
    }

    protected static function split(string $text): array
    {
        return preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    protected static function render(array $tokens, array $hitTerms): string
    {
        return implode(' ', array_map(
            fn ($t) => static::isHit($t, $hitTerms) ? '<mark>' . e($t) . '</mark>' : e($t),
            $tokens
        ));
    }

    /** $hitTerms: [جذر => true] — الجذور اللي البحث طابقها فعلاً. */
    protected static function isHit(string $token, array $hitTerms): bool
    {
        foreach (ArabicText::terms($token) as $term) {
            if (isset($hitTerms[$term])) {
                return true;
            }
        }

        return false;
    }
}
