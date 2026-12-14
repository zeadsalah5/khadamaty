<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Review;
use App\Models\Service;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * صفحات الإعلانات (/lp/{page}): noindex,nofollow + برّه الـ sitemap. هدفها مكالمة أو واتساب.
 * العنوان بيتغيّر حسب المنطقة اللي في ?area= أو في كلمة البحث ?kw= (ValueTrack {keyword}).
 * كلمة البحث نفسها مابتتعرضش — بنطلّع منها اسم منطقة منشورة بس.
 */
class LandingController extends Controller
{
    public function show(Request $request, string $page): View
    {
        $cfg = config('landing.pages.' . $page);
        abort_unless(is_array($cfg), 404);

        $area = $this->matchArea((string) $request->query('area', ''), (string) $request->query('kw', ''));
        $headline = $area
            ? str_replace('{area}', $area->name_ar, $cfg['headline_area'])
            : $cfg['headline'];

        app(Seo::class)
            ->title($headline)
            ->description($cfg['sub'])
            ->canonical('/lp/' . $page)
            ->robots('noindex,nofollow');

        $reviews = \App\Support\ContentCache::remember('home.reviews', fn () =>
            Review::query()->approved()->latest()->take(3)->get(['name', 'area', 'service', 'rating', 'body'])->all());

        // صورة حقيقية من صورة الخدمة المرفوعة (لو موجودة).
        $service = Service::query()->published()->where('slug', $cfg['service_slug'] ?? '')->first();

        return view('landing.show', [
            'page'     => $page,
            'cfg'      => $cfg,
            'headline' => $headline,
            'area'     => $area,
            'image'    => $service?->imageUrl(),
            'steps'    => config('landing.steps', []),
            'reviews'  => $reviews,
            'areas'    => Area::featuredList(),
        ]);
    }

    /** منطقة منشورة من ?area=slug، أو أطول اسم منطقة موجود في كلمة البحث. */
    protected function matchArea(string $slug, string $keyword): ?Area
    {
        $areas = Area::query()->published()->get(['id', 'slug', 'name_ar']);

        if ($slug !== '' && ($hit = $areas->firstWhere('slug', $slug))) {
            return $hit;
        }

        $kw = $this->norm($keyword);
        if ($kw === '') {
            return null;
        }

        // الأطول الأول: «القاهرة الجديدة» قبل «القاهرة».
        return $areas->sortByDesc(fn ($a) => mb_strlen($a->name_ar))
            ->first(fn ($a) => ($n = $this->norm($a->name_ar)) !== '' && str_contains($kw, $n));
    }

    /** توحيد الكتابة العربية للمقارنة: أ/إ/آ ← ا، ة ← ه، ى ← ي، أرقام عربية ← لاتيني. */
    protected function norm(string $s): string
    {
        $s = mb_strtolower(trim(urldecode($s)));
        $s = strtr($s, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        return preg_replace('/\s+/u', ' ', $s);
    }
}
