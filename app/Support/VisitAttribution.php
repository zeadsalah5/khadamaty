<?php

namespace App\Support;

use App\Models\Visit;
use Carbon\CarbonInterface;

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
