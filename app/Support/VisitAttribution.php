<?php

namespace App\Support;

use App\Models\Visit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * مصدر الزائر اللي عمل ضغطة اتصال/واتساب: بندوّر على زيارات نفس الـ IP في آخر 24 ساعة
 * قبل الضغطة. الإعلان ليه الأولوية (لو الزائر جه من إعلان ثم اتنقّل جوّه الموقع)،
 * وبعده أول مصدر خارجي (بحث / AI / سوشيال / منشن)، وإلا «مباشر».
 */
class VisitAttribution
{
    protected const PRIORITY = ['ads', 'search', 'ai', 'social', 'referral'];

    /** @return array{type:string,name:?string} */
    public static function forIp(?string $ip, CarbonInterface $at): array
    {
        if (! $ip) {
            return ['type' => 'direct', 'name' => null];
        }

        $visits = Visit::query()
            ->where('ip', $ip)
            ->where('is_bot', false)
            ->whereBetween('created_at', [$at->copy()->subDay(), $at->copy()->addMinute()])
            ->whereIn('source_type', self::PRIORITY)
            ->get(['source_type', 'source_name']);

        foreach (self::PRIORITY as $type) {
            $hit = $visits->firstWhere('source_type', $type);
            if ($hit) {
                return ['type' => $type, 'name' => $hit->source_name];
            }
        }

        return ['type' => 'direct', 'name' => null];
    }

    /**
     * فلترة ضغطات التواصل حسب مصدر الزائر (نفس منطق forIp: زيارات نفس الـ IP في آخر 24 ساعة،
     * والمصدر الأعلى أولوية هو اللي بيتحسب).
     */
    public static function scopeSource(Builder $q, string $type): Builder
    {
        [$from, $to] = $q->getConnection()->getDriverName() === 'sqlite'
            ? ["datetime(contact_clicks.created_at, '-1 day')", "datetime(contact_clicks.created_at, '+1 minute')"]
            : ['DATE_SUB(contact_clicks.created_at, INTERVAL 1 DAY)', 'DATE_ADD(contact_clicks.created_at, INTERVAL 1 MINUTE)'];

        $has = fn (array $types) => function ($sub) use ($types, $from, $to) {
            $sub->selectRaw('1')->from('visits')
                ->whereColumn('visits.ip', 'contact_clicks.ip')
                ->where('visits.is_bot', false)
                ->whereIn('visits.source_type', $types)
                ->whereRaw("visits.created_at >= {$from}")
                ->whereRaw("visits.created_at <= {$to}");
        };

        if ($type === 'direct') {
            return $q->whereNotExists($has(self::PRIORITY));
        }

        $i = array_search($type, self::PRIORITY, true);
        if ($i === false) {
            return $q;
        }
        $higher = array_slice(self::PRIORITY, 0, $i);

        $q->whereExists($has([$type]));

        return $higher ? $q->whereNotExists($has($higher)) : $q;
    }

    /** عدد ضغطات (اتصال/واتساب) جاية من زوّار الإعلان في الفترة. */
    public static function adClicks(string $clickType, CarbonInterface $from): int
    {
        return \App\Models\ContactClick::query()
            ->where('type', $clickType)
            ->where('created_at', '>=', $from)
            ->get(['ip', 'created_at'])
            ->filter(fn ($c) => self::forIp($c->ip, $c->created_at)['type'] === 'ads')
            ->count();
    }
}
