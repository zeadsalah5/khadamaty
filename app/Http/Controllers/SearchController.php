<?php

namespace App\Http\Controllers;

use App\Support\Search\SearchIndex;
use App\Support\Seo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * بحث الموقع: صفحة النتايج (/search?q=) + الاقتراحات اللحظية (/search/suggest?q=).
 * المحتوى المنشور بس. الصفحة noindex,follow دايماً وبرّه الـ sitemap.
 */
class SearchController extends Controller
{
    protected const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $query = $this->query($request);
        $page = min(500, max(1, $request->integer('page', 1)));
        $total = 0;
        $items = SearchIndex::search($query, self::PER_PAGE, ($page - 1) * self::PER_PAGE, $total);

        app(Seo::class)
            ->title((string) site('search_page_title'))
            ->description((string) site('search_prompt_text'))
            ->canonical('/search')
            ->noindex();

        return view('pages.search', [
            'query'       => $query,
            'results'     => new LengthAwarePaginator($items, $total, self::PER_PAGE, $page, [
                'path'  => route('search'),
                'query' => ['q' => $query],
            ]),
            'breadcrumbs' => [
                ['label' => 'الرئيسية', 'url' => '/'],
                ['label' => (string) site('search_page_title'), 'url' => '/search'],
            ],
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $items = array_map(fn (array $r) => [
            'title' => $r['title'],
            'type'  => (string) site('search_type_' . $r['type']),
            'url'   => $r['url'],
        ], SearchIndex::search($this->query($request), 6));

        return response()->json(['items' => $items])
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'private, max-age=60');
    }

    /** كلام الزائر: نص بس (?q[]= بيتتجاهل)، UTF-8 سليم، وبحد أقصى 100 حرف. */
    protected function query(Request $request): string
    {
        $q = $request->query('q');

        return is_string($q) ? trim(mb_substr(mb_scrub($q, 'UTF-8'), 0, 100)) : '';
    }
}
