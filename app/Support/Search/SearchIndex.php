<?php

namespace App\Support\Search;

use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Support\ContentCache;
use Illuminate\Support\Str;

/**
 * بحث الموقع: فهرس مقلوب (inverted index) متكاش + ترتيب BM25F.
 *
 * - الفهرس بيتبني مرة واحدة من المحتوى المنشور بس (نفس قواعد الظهور للزائر:
 *   منشور + من غير TODO، وصفحات المنطقة/الماركة × خدمة لازم أبوها منشور)،
 *   وبيتكاش forever وبيتمسح تلقائياً مع أي حفظ من الداشبورد (ContentCache::KEYS).
 * - الحقول بأوزان: العنوان ×3، الوصف ×2، المتن ×1.
 * - كل كلمة في الاستعلام بتتوسّع لـ: تطابق تام + مرادفات (من الإعدادات) + بادئة
 *   (للكتابة اللحظية) + تصحيح خطأ إملائي بسيط (Levenshtein) لو مفيش تطابق.
 */
class SearchIndex
{
    public const CACHE_KEY = 'search.index';

    protected const W_TITLE = 3;
    protected const W_SUMMARY = 2;
    protected const W_BODY = 1;
    protected const K1 = 1.2;
    protected const B = 0.75;
    protected const TEXT_LIMIT = 4000;

    /** أوزان أنواع الصفحات (الخدمة أهم من مقال عام بنفس الكلمة). */
    protected const TYPE_BOOST = [
        'service' => 1.25, 'brand_service' => 1.1, 'area_service' => 1.1,
        'brand' => 1.05, 'area' => 1.0, 'post' => 0.95, 'page' => 0.85,
    ];

    /** الفهرس (من الكاش أو يتبني). */
    public static function data(): array
    {
        return ContentCache::remember(self::CACHE_KEY, fn () => static::build());
    }

    // ───────────────────────── بناء الفهرس ─────────────────────────

    public static function build(): array
    {
        $docs = static::documents();
        $postings = [];
        $lengths = [];

        foreach ($docs as $i => $doc) {
            $len = 0;
            foreach ([['title', self::W_TITLE], ['summary', self::W_SUMMARY], ['body', self::W_BODY]] as [$field, $w]) {
                $terms = ArabicText::terms($doc[$field]);
                $len += $w * count($terms);
                foreach ($terms as $t) {
                    $postings[$t][$i] = ($postings[$t][$i] ?? 0) + $w;
                }
            }
            $lengths[$i] = max(1, $len);
        }

        // المتن ميلزمش يتخزّن كله: كفاية بداية للمقتطف.
        foreach ($docs as $i => $doc) {
            $docs[$i] = [
                'type'    => $doc['type'],
                'title'   => $doc['title'],
                'url'     => $doc['url'],
                'summary' => $doc['summary'],
                'text'    => Str::limit(trim($doc['summary'] . ' ' . $doc['body']), self::TEXT_LIMIT, ''),
                'ntitle'  => ArabicText::normalize($doc['title']),
                'nterms'  => array_fill_keys(ArabicText::terms($doc['name']), true),
                'tterms'  => array_fill_keys(ArabicText::terms($doc['title']), true),
            ];
        }

        return [
            'docs'     => $docs,
            'postings' => $postings,
            'lengths'  => $lengths,
            'avg'      => $lengths ? array_sum($lengths) / count($lengths) : 1,
        ];
    }

    /** كل الصفحات المنشورة الظاهرة للزائر كمستندات بحث. */
    public static function documents(): array
    {
        $docs = [];
        $visible = fn ($m) => ! (method_exists($m, 'hasTodo') && $m->hasTodo());

        foreach (Service::query()->published()->orderBy('id')->get() as $s) {
            if (! $visible($s)) continue;
            $docs[] = static::doc('service', $s->name_ar, '/services/' . $s->slug,
                [$s->excerpt, $s->seo_description],
                [$s->body, $s->symptoms, $s->steps, $s->includes, $s->cost_factors, $s->faqs], $s->name_ar);
        }

        foreach (Area::query()->published()->orderBy('id')->get() as $a) {
            if (! $visible($a)) continue;
            $docs[] = static::doc('area', $a->h1 ?: $a->name_ar, '/areas/' . $a->slug,
                [$a->name_ar, $a->excerpt, $a->seo_description],
                [$a->intro, $a->neighborhoods, $a->common_problems, $a->faqs], $a->name_ar);
        }

        foreach (Brand::query()->published()->orderBy('id')->get() as $b) {
            if (! $visible($b)) continue;
            $docs[] = static::doc('brand', $b->h1 ?: $b->name_ar, '/brands/' . $b->slug,
                [$b->name_ar, $b->slug, $b->excerpt, $b->seo_description],
                [$b->intro, $b->common_faults, $b->device_types, $b->maintenance_tips, $b->error_codes, $b->faqs], $b->name_ar);
        }

        foreach (Post::query()->published()->orderByDesc('published_at')->get() as $p) {
            if (! $visible($p)) continue;
            $docs[] = static::doc('post', $p->title_ar, '/blog/' . $p->slug,
                [$p->excerpt, $p->seo_description], [static::markdownText($p->body)]);
        }

        foreach (AreaServicePage::query()->published()->with(['area', 'service'])->orderBy('id')->get() as $p) {
            if (! $p->area?->is_published || ! $p->service?->is_published || ! $visible($p)) continue;
            $docs[] = static::doc('area_service', $p->h1 ?: ($p->service->name_ar . ' في ' . $p->area->name_ar), $p->path(),
                [$p->service->name_ar, $p->area->name_ar, $p->seo_description],
                [$p->intro, $p->steps, $p->faqs]);
        }

        foreach (BrandServicePage::query()->published()->with(['brand', 'service'])->orderBy('id')->get() as $p) {
            if (! $p->brand?->is_published || ! $p->service?->is_published || ! $visible($p)) continue;
            $docs[] = static::doc('brand_service', $p->h1 ?: ($p->service->name_ar . ' ' . $p->brand->name_ar), $p->path(),
                [$p->service->name_ar, $p->brand->name_ar, $p->brand->slug, $p->seo_description],
                [$p->intro, $p->common_faults, $p->symptoms, $p->steps, $p->faqs]);
        }

        foreach (Page::query()->published()->orderBy('id')->get() as $p) {
            if (stripos((string) $p->body . $p->title, 'TODO') !== false) continue;
            $docs[] = static::doc('page', $p->title, '/pages/' . $p->slug,
                [$p->seo_description], [static::markdownText($p->body)]);
        }

        return $docs;
    }

    protected static function doc(string $type, ?string $title, string $url, array $summary, array $body, ?string $name = null): array
    {
        $flat = function (array $values): string {
            $parts = [];
            array_walk_recursive($values, function ($v) use (&$parts) {
                if (is_string($v) || is_numeric($v)) {
                    $parts[] = (string) $v;
                }
            });

            return static::plain(implode(' ', $parts));
        };

        return [
            'type'    => $type,
            'title'   => trim((string) $title),
            // اسم الخدمة/المنطقة/الماركة نفسها (من غير اللي بين قوسين) — لصفحتها الرئيسية بس.
            'name'    => (string) preg_replace('/\([^)]*\)/u', ' ', (string) $name),
            'url'     => $url,
            'summary' => $flat($summary),
            'body'    => $flat($body),
        ];
    }

    /** Markdown => نص عادي (للفهرسة والمقتطف بس). */
    protected static function markdownText(?string $md): string
    {
        return blank($md) ? '' : strip_tags(Str::markdown((string) $md, ['html_input' => 'strip']));
    }

    /** نص عادي: من غير HTML ولا رموز Markdown ولا مسافات زيادة. */
    protected static function plain(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $text) ?? $text; // [نص](لينك) => نص
        $text = preg_replace('/[*_`#>|]+/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    // ───────────────────────── البحث ─────────────────────────

    /**
     * صفحة من النتايج؛ $total بيرجع بالعدد الكلي.
     *
     * @return array<int, array{type:string,title:string,url:string,snippet:string,title_html:string,score:float}>
     */
    public static function search(string $query, int $limit = 20, int $offset = 0, int &$total = 0): array
    {
        $total = 0;
        $qTerms = ArabicText::queryTerms($query);
        if ($qTerms === []) {
            return [];
        }

        $index = static::data();
        $docs = $index['docs'];
        $postings = $index['postings'];
        $n = count($docs);
        if ($n === 0) {
            return [];
        }

        $synonyms = static::synonyms();
        $scores = [];   // doc => مجموع
        $matched = [];  // doc => عدد كلمات الاستعلام اللي اتطابقت
        $expanded = []; // كلمة الاستعلام => مرشّحاتها بأوزانها
        $hitTerms = []; // جذور اتطابقت (للتمييز في المقتطف)

        foreach ($qTerms as $q) {
            $expanded[] = $candidates = static::expand($q, $postings, $synonyms);
            $best = [];
            foreach ($candidates as $term => $weight) {
                $hitTerms[$term] = true;
                $list = $postings[$term];
                $df = count($list);
                $idf = log(1 + ($n - $df + 0.5) / ($df + 0.5));
                foreach ($list as $doc => $tf) {
                    $norm = $tf * (self::K1 + 1) / ($tf + self::K1 * (1 - self::B + self::B * $index['lengths'][$doc] / $index['avg']));
                    $s = $weight * $idf * $norm;
                    if ($s > ($best[$doc] ?? 0)) {
                        $best[$doc] = $s;
                    }
                }
            }
            foreach ($best as $doc => $s) {
                $scores[$doc] = ($scores[$doc] ?? 0) + $s;
                $matched[$doc] = ($matched[$doc] ?? 0) + 1;
            }
        }

        if ($scores === []) {
            return [];
        }

        $wanted = count($qTerms);
        $nq = ArabicText::normalize($query);
        $full = max($matched) === $wanted;

        foreach ($scores as $doc => $s) {
            // لو فيه نتايج فيها كل الكلمات بنكتفي بيها؛ غير كده الأقرب (أكتر كلمات) الأول.
            if ($full && $matched[$doc] < $wanted) {
                unset($scores[$doc]);
                continue;
            }
            $s *= ($matched[$doc] / $wanted) ** 2;
            $s *= self::TYPE_BOOST[$docs[$doc]['type']] ?? 1;

            // كل ما العنوان غطّى كلمات أكتر من الاستعلام، النتيجة أدق.
            foreach ($expanded as $candidates) {
                $inTitle = array_intersect_key($candidates, $docs[$doc]['tterms']);
                $s += $inTitle ? 8 * max($inTitle) / $wanted : 0;
            }

            // الزائر كتب اسم الخدمة/المنطقة/الماركة كامل => صفحتها الرئيسية قبل المقالات عنها.
            // الوزن بيقل لو الاستعلام فيه كلام تاني («صيانة تكييف مدينة نصر» مش «مدينة نصر»).
            if ($names = $docs[$doc]['nterms']) {
                $covered = array_filter($expanded, fn ($c) => array_intersect_key($c, $names) !== []);
                if (array_diff_key($names, ...$covered) === []) {
                    $s += 14 * (count($covered) / $wanted) ** 2;
                }
            }

            $title = $docs[$doc]['ntitle'];
            if ($nq !== '' && $title !== '') {
                if ($title === $nq) {
                    $s += 6;
                } elseif (str_starts_with($title, $nq)) {
                    $s += 3;
                } elseif (str_contains($title, $nq)) {
                    $s += 2;
                }
            }
            $scores[$doc] = $s;
        }

        arsort($scores);
        $total = count($scores);

        $out = [];
        foreach (array_slice($scores, $offset, $limit, true) as $doc => $s) {
            $d = $docs[$doc];
            $out[] = [
                'type'       => $d['type'],
                'title'      => $d['title'],
                'url'        => url($d['url']),
                'title_html' => Highlighter::mark($d['title'], $hitTerms),
                'snippet'    => Highlighter::snippet($d['text'], $hitTerms),
                'score'      => round($s, 4),
            ];
        }

        return $out;
    }

    /**
     * توسيع كلمة: [جذر => وزن]. تام 1، مرادف 0.9، بادئة 0.75، شيل حرف عطف 0.85، خطأ إملائي 0.55.
     */
    protected static function expand(string $q, array $postings, array $synonyms): array
    {
        $out = [];
        $add = function (string $term, float $w) use (&$out, $postings) {
            if (isset($postings[$term]) && $w > ($out[$term] ?? 0)) {
                $out[$term] = $w;
            }
        };

        $add($q, 1.0);
        foreach ($synonyms[$q] ?? [] as $syn) {
            $add($syn, 0.9);
        }

        // «وتركيب» / «بفريون» => «تركيب» / «فريون».
        foreach (ArabicText::CLITICS as $c) {
            if (mb_strlen($q) >= 4 && str_starts_with($q, $c)) {
                $rest = ArabicText::stem(mb_substr($q, 1));
                $add($rest, 0.85);
                foreach ($synonyms[$rest] ?? [] as $syn) {
                    $add($syn, 0.8);
                }
            }
        }

        // بادئة (الزائر لسه بيكتب): «تكي» => «تكييف».
        $qLen = mb_strlen($q);
        if ($qLen >= 2) {
            $count = 0;
            foreach ($postings as $term => $_) {
                $term = (string) $term;
                if ($term !== $q && str_starts_with($term, $q)) {
                    $add($term, max(0.5, 0.8 - 0.04 * (mb_strlen($term) - $qLen)));
                    if (++$count >= 40) {
                        break;
                    }
                }
            }
        }

        // تصحيح إملائي بسيط لو مفيش ولا تطابق: «تكيييف» / «سامسونح».
        if ($out === [] && $qLen >= 4) {
            $max = $qLen >= 7 ? 2 : 1;
            foreach ($postings as $term => $_) {
                $term = (string) $term;
                if (abs(mb_strlen($term) - $qLen) > $max) {
                    continue;
                }
                $d = ArabicText::distance($q, $term, $max);
                if ($d <= $max) {
                    $add($term, $d === 1 ? 0.6 : 0.45);
                }
            }
        }

        return $out;
    }

    /** المرادفات من الإعدادات: [جذر => [جذور مرادفة]]. */
    public static function synonyms(): array
    {
        $map = [];
        foreach ((array) site('search_synonyms') as $group) {
            $raw = is_array($group) ? ($group['words'] ?? '') : (string) $group;
            $terms = array_values(array_unique(array_filter(array_map(
                fn ($w) => ArabicText::stem(implode(' ', ArabicText::words($w))),
                preg_split('/[,،\n]+/u', (string) $raw) ?: []
            ))));
            foreach ($terms as $t) {
                foreach ($terms as $o) {
                    if ($o !== $t) {
                        $map[$t][] = $o;
                    }
                }
            }
        }

        return $map;
    }
}
