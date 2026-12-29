<?php

namespace App\Support;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Service;

/**
 * صندوق «خدمة قريبة» بين خدمتين مرتبطتين (مثلاً تركيب تكييف ↔ فك وتركيب تكييف).
 * الأزواج والنصوص من الإعدادات (service_cross_links) مع fallback لـ config/site.php.
 *
 * الرابط بيروح لأقرب صفحة منشورة للخدمة التانية: نفس المنطقة (منطقة × خدمة) أو نفس الماركة
 * (ماركة × خدمة)، وإلا صفحة الخدمة العامة. لو الخدمة التانية مش منشورة الصندوق مابيظهرش.
 */
class ServiceCrossLinks
{
    /** @return array{lead:string,text:string,sub:string,url:string}|null */
    public static function for(?string $serviceSlug, ?Area $area = null, ?Brand $brand = null): ?array
    {
        if (! $serviceSlug) {
            return null;
        }

        $pair = collect((array) Settings::get('service_cross_links'))
            ->first(fn ($p) => ($p['from'] ?? null) === $serviceSlug && filled($p['to'] ?? null) && filled($p['text'] ?? null));
        if (! $pair || $pair['to'] === $serviceSlug) {
            return null;
        }

        $target = Service::query()->published()->where('slug', $pair['to'])->first(['id', 'slug']);
        if (! $target) {
            return null;
        }

        $url = '/services/' . $target->slug;
        if ($area && ($page = AreaServicePage::query()->published()
                ->where('area_id', $area->id)->where('service_id', $target->id)->first())) {
            $url = $page->path();
        } elseif ($brand && ($page = BrandServicePage::query()->published()
                ->where('brand_id', $brand->id)->where('service_id', $target->id)->first())) {
            $url = $page->path();
        }

        return [
            'lead' => trim((string) ($pair['lead'] ?? '')),
            'text' => trim((string) $pair['text']),
            'sub'  => trim((string) ($pair['sub'] ?? '')),
            'url'  => $url,
        ];
    }
}
