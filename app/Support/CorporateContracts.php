<?php

namespace App\Support;

/**
 * عقود الشركات (/corporate-ac-contracts) — المصدر الوحيد للأسعار والمعادلة.
 *
 * القيم من الداشبورد (الإعدادات ← صفحة عقود الشركات) مع fallback لـ config/site.php.
 * الأسعار فاضية افتراضياً: الحاسبة مابتظهرش غير لما يبقى فيه سعر لنوع وحدة واحد على الأقل
 * ودورية زيارات واحدة على الأقل (ready()). نفس المعادلة بتتحسب في الـ JS (للعرض) وهنا
 * (للطلب اللي بيتسجل) — السيرفر مابيثقش في أرقام جاية من المتصفح.
 *
 * المعادلة:
 *   تكلفة الزيارة   = Σ (عدد الوحدات × سعر الزيارة للنوع)
 *   الصافي السنوي   = تكلفة الزيارة × عدد الزيارات × (1 − خصم الكمية) × (1 + زيادة الاستجابة)
 *   الإجمالي        = الصافي × (1 + الضريبة) لو الضريبة مفعّلة
 *   الشهري المكافئ  = الإجمالي ÷ 12،  ولكل وحدة = الشهري ÷ عدد الوحدات
 */
class CorporateContracts
{
    /** أنواع الوحدات بترتيب ثابت (المفتاح => الاسم). الأسعار والوصف من الإعدادات. */
    public const UNIT_TYPES = [
        'split'    => 'سبليت',
        'cassette' => 'كاسيت / فري ستاند',
        'ducted'   => 'كونسيلد / مركزي / VRF',
    ];

    public const MAX_UNITS_PER_TYPE = 2000;

    /** @return list<array{key:string,label:string,desc:string,rate:int}> الأنواع اللي ليها سعر بس */
    public static function unitTypes(): array
    {
        $out = [];
        foreach (self::UNIT_TYPES as $key => $label) {
            $rate = static::positiveInt(Settings::get('corp_rate_' . $key));
            if ($rate === null) {
                continue;
            }
            $out[] = [
                'key'   => $key,
                'label' => $label,
                'desc'  => trim((string) Settings::get('corp_desc_' . $key)),
                'rate'  => $rate,
            ];
        }

        return $out;
    }

    /** @return list<array{label:string,visits:int,fit:string}> */
    public static function frequencies(): array
    {
        return collect((array) Settings::get('corp_frequencies'))
            ->map(fn ($f) => [
                'label'  => trim((string) ($f['label'] ?? '')),
                'visits' => (int) ($f['visits'] ?? 0),
                'fit'    => trim((string) ($f['fit'] ?? '')),
            ])
            ->filter(fn ($f) => $f['label'] !== '' && $f['visits'] >= 1 && $f['visits'] <= 52)
            ->values()
            ->all();
    }

    /**
     * كل مستويات الاستجابة (للمحتوى)، وpercent = null لو مالهاش سعر.
     *
     * @return list<array{label:string,percent:float|null}>
     */
    public static function slaOptions(): array
    {
        return collect((array) Settings::get('corp_sla_options'))
            ->map(function ($o) {
                $p = $o['percent'] ?? null;

                return [
                    'label'   => trim((string) ($o['label'] ?? '')),
                    'percent' => is_numeric($p) && (float) $p >= 0 && (float) $p <= 200 ? (float) $p : null,
                ];
            })
            ->filter(fn ($o) => $o['label'] !== '')
            ->values()
            ->all();
    }

    /** مستويات الاستجابة اللي ليها سعر بس (اللي بتظهر في الحاسبة). */
    public static function pricedSlaOptions(): array
    {
        return array_values(array_filter(static::slaOptions(), fn ($o) => $o['percent'] !== null));
    }

    /** @return list<array{min_units:int,percent:float}> مرتبة تصاعدي */
    public static function discountTiers(): array
    {
        return collect((array) Settings::get('corp_discount_tiers'))
            ->map(fn ($t) => [
                'min_units' => (int) ($t['min_units'] ?? 0),
                'percent'   => is_numeric($t['percent'] ?? null) ? (float) $t['percent'] : -1,
            ])
            ->filter(fn ($t) => $t['min_units'] >= 1 && $t['percent'] > 0 && $t['percent'] < 100)
            ->sortBy('min_units')
            ->values()
            ->all();
    }

    public static function minUnits(): ?int
    {
        return static::positiveInt(Settings::get('corp_min_units'));
    }

    /** نسبة الضريبة (٪) — 0 لو مقفولة. */
    public static function vatRate(): float
    {
        if (! (bool) Settings::get('corp_vat_enabled')) {
            return 0.0;
        }
        $rate = Settings::get('corp_vat_rate');

        return is_numeric($rate) && (float) $rate > 0 && (float) $rate < 100 ? (float) $rate : 0.0;
    }

    /** الحاسبة تظهر؟ لازم سعر لنوع واحد على الأقل + دورية واحدة على الأقل. */
    public static function ready(): bool
    {
        return static::unitTypes() !== [] && static::frequencies() !== [];
    }

    public static function discountFor(int $units): float
    {
        $pct = 0.0;
        foreach (static::discountTiers() as $tier) {
            if ($units >= $tier['min_units']) {
                $pct = $tier['percent'];
            }
        }

        return $pct;
    }

    /**
     * التقدير على السيرفر من مدخلات الفورم.
     *
     * @param  array<string,mixed>  $counts  [split => n, cassette => n, ducted => n]
     * @return array<string,mixed>|null  null لو الحاسبة مش جاهزة أو الدورية مش معروفة
     */
    public static function estimate(array $counts, ?int $frequencyIndex, ?int $slaIndex): ?array
    {
        $types = static::unitTypes();
        $freqs = static::frequencies();
        if ($types === [] || $frequencyIndex === null || ! isset($freqs[$frequencyIndex])) {
            return null;
        }

        $units = [];
        $perVisit = 0;
        $total = 0;
        foreach ($types as $t) {
            $n = max(0, min(self::MAX_UNITS_PER_TYPE, (int) ($counts[$t['key']] ?? 0)));
            if ($n > 0) {
                $units[] = ['type' => $t['label'], 'count' => $n, 'rate' => $t['rate']];
                $perVisit += $n * $t['rate'];
                $total += $n;
            }
        }
        if ($total === 0) {
            return null;
        }

        $freq = $freqs[$frequencyIndex];
        $slas = static::pricedSlaOptions();
        $sla = ($slaIndex !== null && isset($slas[$slaIndex])) ? $slas[$slaIndex] : null;

        $discount = static::discountFor($total);
        $vat = static::vatRate();
        $net = $perVisit * $freq['visits'] * (1 - $discount / 100) * (1 + ($sla['percent'] ?? 0) / 100);
        $gross = $net * (1 + $vat / 100);

        return [
            'units'            => $units,
            'total_units'      => $total,
            'frequency'        => $freq['label'],
            'visits'           => $freq['visits'],
            'sla'              => $sla['label'] ?? null,
            'sla_percent'      => $sla['percent'] ?? null,
            'discount_percent' => $discount,
            'vat_percent'      => $vat,
            'per_visit'        => (int) round($perVisit),
            'annual_net'       => (int) round($net),
            'annual_total'     => (int) round($gross),
            'monthly'          => (int) round($gross / 12),
            'monthly_per_unit' => (int) round($gross / 12 / $total),
        ];
    }

    /** بيانات الحاسبة للـ JS (data-corp-config). */
    public static function clientConfig(): array
    {
        return [
            'types'     => array_map(fn ($t) => ['key' => $t['key'], 'rate' => $t['rate']], static::unitTypes()),
            'freqs'     => array_map(fn ($f) => ['visits' => $f['visits']], static::frequencies()),
            'slas'      => array_map(fn ($o) => ['percent' => $o['percent']], static::pricedSlaOptions()),
            'tiers'     => static::discountTiers(),
            'vat'       => static::vatRate(),
            'minUnits'  => static::minUnits(),
            'maxPerType' => self::MAX_UNITS_PER_TYPE,
        ];
    }

    /**
     * سطور ملخص التقدير (للإيميل والداشبورد).
     *
     * @return list<array{0:string,1:string}>
     */
    public static function summaryLines(?array $estimate): array
    {
        if (empty($estimate)) {
            return [];
        }

        $money = fn ($n) => number_format((int) $n) . ' ج.م';
        $lines = [];
        $units = collect($estimate['units'] ?? [])->map(fn ($u) => ($u['count'] ?? 0) . ' ' . ($u['type'] ?? ''))->implode('، ');
        if ($units !== '') {
            $lines[] = ['الأجهزة', $units];
        }
        if (! empty($estimate['frequency'])) {
            $lines[] = ['الدورية', $estimate['frequency'] . ' (' . ($estimate['visits'] ?? '') . ' زيارة/سنة)'];
        }
        if (! empty($estimate['sla'])) {
            $lines[] = ['الاستجابة', $estimate['sla']];
        }
        if (isset($estimate['annual_total'])) {
            $vat = (float) ($estimate['vat_percent'] ?? 0);
            $lines[] = ['التقدير السنوي', $money($estimate['annual_total']) . ($vat > 0 ? ' شامل الضريبة' : '')];
            $lines[] = ['الشهري المكافئ', $money($estimate['monthly'] ?? 0)];
        }

        return $lines;
    }

    protected static function positiveInt(mixed $v): ?int
    {
        return is_numeric($v) && (int) $v > 0 ? (int) $v : null;
    }
}
