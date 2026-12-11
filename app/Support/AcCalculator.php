<?php

namespace App\Support;

/**
 * بيانات حاسبة قدرة التكييف (/ac-calculator) — المصدر الوحيد للمقاسات والمعامل.
 *
 * القيم من الداشبورد (إعدادات الموقع ← تبويب «حاسبة التكييف») مع fallback لـ config/site.php.
 * المقاسات لازم تطابق سلم الأسعار المنشور (1.5 / 2.25 / 3 / 5 حصان) — مفيش مقاسات ثابتة في الـ JS:
 * الصفحة بتطبع البيانات دي في data-attribute والسكريبت بيقرا منها، وجدول «الدليل السريع» بيتولّد منها كمان.
 */
class AcCalculator
{
    /** حِمل تقريبي لكل فرد زيادة عن اتنين (BTU). */
    public const PEOPLE_BTU = 600;

    /**
     * @return array{btuPerM2:int, peopleBtu:int, sizes:list<array{btu:int,label:string}>, overLabel:string, guide:list<array{area:string,hp:string}>}
     */
    public static function data(): array
    {
        $factor = (int) Settings::get('ac_calc_btu_per_m2');
        if ($factor < 300 || $factor > 2000) {
            $factor = (int) config('site.ac_calc_btu_per_m2', 800);
        }

        $sizes = static::normalizeSizes((array) Settings::get('ac_calc_sizes'));
        if ($sizes === []) {
            $sizes = static::normalizeSizes((array) config('site.ac_calc_sizes', []));
        }

        $out = [];
        $guide = [];
        $prevMax = 0;
        foreach ($sizes as $i => $size) {
            $label = static::digits($size['hp']) . ' حصان';
            $out[] = ['btu' => $size['btu'], 'label' => $label];

            $max = (int) floor($size['btu'] / $factor);
            $area = $i === 0
                ? 'حتى ' . static::digits((string) $max) . ' م²'
                : static::digits((string) ($prevMax + 1)) . ' – ' . static::digits((string) $max) . ' م²';
            if ($max > $prevMax) {
                $guide[] = ['area' => $area, 'hp' => $label];
                $prevMax = $max;
            }
        }

        $last = end($out);

        return [
            'btuPerM2' => $factor,
            'peopleBtu' => self::PEOPLE_BTU,
            'sizes' => $out,
            'overLabel' => $last ? 'أكتر من ' . $last['label'] : '',
            'guide' => $guide,
        ];
    }

    /**
     * يرتّب المقاسات تصاعدياً ويشيل أي سطر ناقص أو رقمه غير منطقي أو مكرر.
     *
     * @return list<array{btu:int,hp:string}>
     */
    protected static function normalizeSizes(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $btu = (int) ($row['btu'] ?? 0);
            $hp = trim((string) ($row['hp'] ?? ''));
            if ($btu < 5000 || $btu > 200000 || $hp === '') {
                continue;
            }
            $clean[$btu] = ['btu' => $btu, 'hp' => $hp];
        }
        ksort($clean);

        return array_values($clean);
    }

    /** أرقام عربية (هندية) للعرض: 1.5 ← ١.٥ */
    public static function digits(string $value): string
    {
        return strtr($value, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']);
    }
}
