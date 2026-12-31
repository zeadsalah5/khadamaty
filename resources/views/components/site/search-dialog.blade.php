{{--
    نافذة البحث: <dialog> أصلي (Esc وحبس التركيز جاهزين من المتصفح).
    الاقتراحات بتتجاب من /search/suggest وبتترسم بـ textContent (resources/js/app.js: initSearch).
--}}
@php $popular = array_filter((array) site('search_popular'), 'filled'); @endphp
<dialog id="site-search" class="search-dialog" aria-label="{{ site('search_page_title') }}"
        data-suggest-url="{{ route('search.suggest') }}">
    <div class="mb-3 flex items-center justify-between gap-4">
        <p class="text-lg font-extrabold text-ink">{{ site('search_page_title') }}</p>
        <button type="button" data-search-close aria-label="إغلاق البحث"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-muted transition-colors hover:bg-surface hover:text-ink">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <x-site.search-form id="site-search-input" />

    @if ($popular)
        <div data-search-popular class="mt-5">
            <x-site.search-popular :items="$popular" />
        </div>
    @endif

    <p data-search-status role="status" class="mt-4 text-sm text-muted empty:hidden"
       data-empty="{{ site('search_empty_title') }}" data-error="{{ site('search_error_text') }}"></p>
    <ul data-search-results class="mt-3 divide-y divide-line empty:hidden"></ul>
    <a data-search-all href="{{ route('search') }}" hidden
       class="mt-3 inline-block py-2 text-sm font-bold text-brand hover:underline">{{ site('search_all_label') }}</a>
</dialog>
