@extends('layouts.app')

{{--
    صفحة نتايج البحث (noindex,follow).
    متغيرات: $query, $results (paginator), $breadcrumbs
    title_html/snippet جايين من Highlighter: كل كلمة متعملها escape والوسم الوحيد <mark>.
--}}

@section('content')
    @php $popular = array_filter((array) site('search_popular'), 'filled'); @endphp

    <x-breadcrumbs :items="$breadcrumbs" />

    <div class="mx-auto max-w-6xl px-4 pt-6 pb-16">
        <div class="max-w-3xl">
            <h1 class="mb-5 text-3xl font-extrabold md:text-4xl">{{ site('search_page_title') }}</h1>

            <x-site.search-form id="search-page-input" :value="$query" />

            @if ($query === '')
                <p class="mt-5 text-muted">{{ site('search_prompt_text') }}</p>
                @if ($popular)
                    <div class="mt-6"><x-site.search-popular :items="$popular" /></div>
                @endif
            @elseif ($results->total() === 0)
                <section class="mt-10" data-search-empty>
                    <h2 class="text-xl font-extrabold wrap-anywhere">{{ strtr(site('search_empty_title'), [':q' => $query]) }}</h2>
                    <p class="mt-2 text-muted leading-relaxed">{{ site('search_empty_text') }}</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ url('/') }}#booking"
                           class="inline-flex items-center rounded-full bg-brand px-6 py-3 font-bold text-white transition-colors hover:bg-brand-600">{{ site('search_book_label') }}</a>
                        @if (\App\Support\Site::hasWhatsapp())
                            <a href="https://wa.me/{{ \App\Support\Site::whatsappNumber() }}" target="_blank" rel="noopener"
                               class="inline-flex items-center rounded-full border border-accent px-6 py-3 font-bold text-accent-600 transition-colors hover:bg-accent hover:text-white">{{ site('search_whatsapp_label') }}</a>
                        @endif
                    </div>
                    @if ($popular)
                        <div class="mt-9"><x-site.search-popular :items="$popular" /></div>
                    @endif
                </section>
            @else
                <p class="mt-5 text-sm text-muted wrap-anywhere">{{ strtr(site('search_results_text'), [':count' => $results->total(), ':q' => $query]) }}</p>

                <ol class="mt-2 divide-y divide-line" data-search-list>
                    @foreach ($results as $result)
                        <li class="py-5">
                            <div class="flex items-baseline justify-between gap-4">
                                <h2 class="min-w-0 text-lg font-bold leading-snug">
                                    <a href="{{ $result['url'] }}" class="search-hit text-ink transition-colors hover:text-brand">{!! $result['title_html'] !!}</a>
                                </h2>
                                <span class="shrink-0 text-sm text-muted">{{ site('search_type_' . $result['type']) }}</span>
                            </div>
                            @if ($result['snippet'] !== '')
                                <p class="search-hit mt-1.5 leading-relaxed text-muted wrap-anywhere">{!! $result['snippet'] !!}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($results->hasPages())
                    <div class="mt-8">{{ $results->onEachSide(1)->links('pagination.blog') }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
