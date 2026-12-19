<?php

namespace App\Support;

use App\Models\AreaServicePage;
use App\Models\Service;

/**
 * سطر روابط المناطق في محتوى الخدمة (قسم «… في كل مناطق الخدمة»):
 * سطر Markdown فيه روابط زي [المعادي](/areas/maadi/ac-repair)، مفصولة بـ «، ».
 *
 * refresh() بيكمّل السطر ده بكل صفحات (منطقة × الخدمة) المنشورة والكاملة (نفس شرط السايت ماب):
 * الروابط الموجودة بتفضل بترتيبها، والناقصة بتتضاف في الآخر، واللي صفحتها اتشالت بتتشال.
 * لو مفيش سطر بالشكل ده في المحتوى مابيعملش حاجة (مابيضيفش أقسام جديدة).
 */
class ServiceAreaLinks
{
    /** @return array<string, string> رابط => اسم المنطقة، للصفحات المنشورة الكاملة */
    public static function publishedPages(Service $service): array
    {
        return AreaServicePage::query()->published()
            ->where('service_id', $service->id)
            ->with('area')
            ->get()
            ->filter(fn ($p) => $p->hasCompleteContent() && $p->area && $p->area->is_published)
            ->sortBy(fn ($p) => [(int) ! $p->area->is_featured, (int) ($p->area->featured_order ?? 99), $p->area->name_ar])
            ->mapWithKeys(fn ($p) => ['/areas/' . $p->area->slug . '/' . $service->slug => $p->area->name_ar])
            ->all();
    }

    /** بيرجّع المحتوى بعد تحديث سطر الروابط (أو null لو مفيش سطر أو مفيش تغيير). */
    public static function refreshedBody(Service $service): ?string
    {
        $body = (string) $service->body;
        if ($body === '' || ! $service->is_published) {
            return null;
        }

        $slug = preg_quote($service->slug, '/');
        $link = '\[([^\]\n]+)\]\((\/areas\/[a-z0-9-]+\/' . $slug . ')\)';
        // سطر كامل مكوّن من رابطين أو أكتر من النوع ده بس (مع فواصل).
        $linePattern = '/^[ \t]*' . $link . '(?:[ \t]*[،,][ \t]*' . $link . ')+[ \t]*[.،]?[ \t]*$/mu';

        if (! preg_match($linePattern, $body, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $line = $m[0][0];
        $published = static::publishedPages($service);

        preg_match_all('/' . $link . '/u', $line, $links, PREG_SET_ORDER);
        $kept = [];
        foreach ($links as [, $name, $url]) {
            if (isset($published[$url]) && ! isset($kept[$url])) {
                $kept[$url] = $name; // نفس الاسم والترتيب اللي كاتبه صاحب المحتوى
            }
        }
        foreach ($published as $url => $name) {
            $kept[$url] ??= $name;
        }

        if (count($kept) < 2) {
            return null;
        }

        $newLine = implode('، ', array_map(fn ($url, $name) => '[' . $name . '](' . $url . ')', array_keys($kept), $kept));
        if ($newLine === trim($line)) {
            return null;
        }

        return substr_replace($body, $newLine, $m[0][1], strlen($line));
    }

    /** بيحفظ التحديث. بيرجّع true لو المحتوى اتغيّر. */
    public static function refresh(Service $service): bool
    {
        $body = static::refreshedBody($service);
        if ($body === null) {
            return false;
        }

        $service->body = $body;
        $service->save();

        return true;
    }
}
