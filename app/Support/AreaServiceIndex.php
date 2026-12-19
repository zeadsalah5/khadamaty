<?php

namespace App\Support;

use App\Models\AreaServicePage;

/**
 * فهرس صفحات (منطقة × خدمة) المنشورة والكاملة (نفس شرط السايت ماب)، متكاش وبيتمسح مع أي حفظ.
 * بيستخدمه هب المناطق (/areas) وهب الخدمات (/services) عشان يربطوا بصفحات الخدمة في كل منطقة.
 */
class AreaServiceIndex
{
    /** @return array<int, array{area: string, area_name: string, service: string, service_name: string, url: string}> */
    public static function all(): array
    {
        return ContentCache::remember('links.area_services', fn () => AreaServicePage::query()->published()
            ->with(['area', 'service'])
            ->get()
            ->filter(fn ($p) => $p->hasCompleteContent()
                && $p->area && $p->area->is_published
                && $p->service && $p->service->is_published)
            ->sortBy(fn ($p) => $p->service->id)
            ->map(fn ($p) => [
                'area'         => $p->area->slug,
                'area_name'    => $p->area->name_ar,
                'service'      => $p->service->slug,
                'service_name' => $p->service->name_ar,
                'url'          => '/areas/' . $p->area->slug . '/' . $p->service->slug,
            ])->values()->all());
    }

    /** صفحات الخدمات المتاحة في منطقة. */
    public static function forArea(string $areaSlug): array
    {
        return array_values(array_filter(static::all(), fn ($r) => $r['area'] === $areaSlug));
    }

    /** المناطق المتاحة لخدمة، بترتيب المناطق المميّزة الأول ($order = slugs بالترتيب). */
    public static function forService(string $serviceSlug, array $order = []): array
    {
        $rows = array_values(array_filter(static::all(), fn ($r) => $r['service'] === $serviceSlug));
        if ($order) {
            $rank = array_flip($order);
            usort($rows, fn ($a, $b) => ($rank[$a['area']] ?? 999) <=> ($rank[$b['area']] ?? 999));
        }

        return $rows;
    }
}
