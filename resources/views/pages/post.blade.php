@extends('layouts.app')

{{--
    صفحة مقال مفرد (/blog/{slug}) — المرحلة 5.
    متغيرات: $post, $title, $subtitle, $canonical, $content (ArticleContent),
             $related, $services, $serviceIcons, $breadcrumbs
    المتن متخزّن Markdown، بيترندر HTML آمن + فهرس محتويات تلقائي من H2.
--}}

@php
    $published = $post->published_at;
    // آخر تعديل حقيقي في المحتوى — مش أي حفظ (شوف Post::CONTENT_FIELDS).
    $modified = $post->contentUpdatedAt();
    $showModified = $published && $modified && $modified->gt($published->copy()->addDay());

    // رابط تحويلي جوّه المقال (قبل أول H2) + أسئلة FAQPage من متن المقال.
    $primaryLink = \App\Support\ArticleLinks::primary($post);
    $articleFaqs = \App\Support\ArticleLinks::faqs((string) $post->body);
    $bodyHtml = $content->html;
    if ($primaryLink) {
        // flex-wrap: الزرار (shrink-0) بينزل سطر لوحده لو العرض مايكفيش، بدل ما يطلع بره الكارت.
        $box = '<aside class="not-prose my-8 rounded-2xl border-2 border-brand/20 bg-brand-50 p-5 md:p-6 flex flex-col flex-wrap sm:flex-row sm:items-center gap-4 justify-between">'
            .'<div><p class="font-extrabold text-lg text-ink">محتاج '.e($primaryLink['label']).'؟</p>'
            .'<p class="text-muted text-sm mt-1">فني في نفس اليوم، والدفع بعد ما الجهاز يشتغل أو الخدمة تتم.</p></div>'
            .'<a style="color:#fff;text-decoration:none" href="'.e($primaryLink['url']).'" class="shrink-0 inline-flex items-center justify-center px-5 py-3 rounded-full bg-brand hover:bg-brand-600 text-white font-bold transition-colors">'
            .'تفاصيل وأسعار '.e($primaryLink['label']).'</a></aside>';
        $pos = strpos($bodyHtml, '<h2');
        $bodyHtml = $pos === false ? $bodyHtml.$box : substr_replace($bodyHtml, $box, $pos, 0);
    }

    // CTA اتصال في نص المقال (قبل H2 اللي في النص) — يحث العميل يطلب الخدمة من جوّه المقال.
    preg_match_all('/<h2/', $bodyHtml, $h2s, PREG_OFFSET_CAPTURE);
    if (count($h2s[0]) >= 3) {
        $mid = $h2s[0][intdiv(count($h2s[0]), 2)][1];
        $wa = \App\Support\Site::whatsappNumber();
        $callBox = '<aside class="not-prose my-8 rounded-2xl bg-navy text-white p-5 md:p-6 text-center">'
            .'<p class="font-extrabold text-xl">عايز فني يشوف تكييفك النهارده؟</p>'
            .'<p class="text-white/80 text-sm mt-1 mb-4">'.($primaryLink ? e($primaryLink['label']).' — ' : '').'الكشف والتكلفة قبل الشغل، والدفع بعد ما الجهاز يشتغل أو الخدمة تتم.</p>'
            .'<div class="flex flex-wrap justify-center gap-3">'
            .'<a style="color:#fff;text-decoration:none" href="'.e(call_href(url('/').'#booking')).'" class="inline-flex items-center px-6 py-3 rounded-full bg-brand hover:bg-brand-600 text-white font-bold transition-colors">'.e(call_label()).'</a>'
            .($wa ? '<a style="color:#fff;text-decoration:none" href="https://wa.me/'.e($wa).'" target="_blank" rel="noopener" class="inline-flex items-center px-6 py-3 rounded-full bg-accent hover:bg-accent-600 text-white font-bold transition-colors">اطلب على واتساب</a>' : '')
            .'</div></aside>';
        $bodyHtml = substr_replace($bodyHtml, $callBox, $mid, 0);
    }
@endphp

@if (! empty($articleFaqs))
    @push('schema')
        <x-schema.faq-page :items="$articleFaqs" />
    @endpush
@endif

@push('schema')
    <x-schema.article
        :headline="$post->title_ar"
        :description="$post->seo_description ?: $post->excerpt"
        :url="$canonical"
        :image="$post->cover ? asset('images/blog/' . $post->cover) : null"
        :datePublished="$published?->toAtomString()"
        :dateModified="$modified?->toAtomString()" />
@endpush

@section('content')
    <x-breadcrumbs :items="$breadcrumbs" />

    {{-- ============ هيدر المقال ============ --}}
    <header class="mx-auto max-w-3xl px-4 pt-6 pb-8">
        @if ($post->category)
            <a href="{{ route('blog.category', $post->category->slug) }}"
               class="inline-flex items-center rounded-full bg-brand-50 text-brand text-sm font-bold px-4 py-1.5 mb-4 hover:bg-brand hover:text-white transition-colors">
                {{ $post->category->name_ar }}
            </a>
        @endif

        <h1 class="text-3xl md:text-4xl font-extrabold leading-tight mb-4 text-balance">{{ $title }}</h1>

        @if ($subtitle)
            <p class="text-muted text-lg leading-relaxed mb-5">{{ $subtitle }}</p>
        @endif

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-muted border-t border-line pt-5">
            @if ($published)
                <span class="inline-flex items-center gap-1.5">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    نُشر <time datetime="{{ $published->toDateString() }}">{{ $published->locale('ar')->isoFormat('D MMMM YYYY') }}</time>
                </span>
            @endif
            @if ($showModified)
                <span class="inline-flex items-center gap-1.5">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                    آخر تحديث <time datetime="{{ $modified->toDateString() }}">{{ $modified->locale('ar')->isoFormat('D MMMM YYYY') }}</time>
                </span>
            @endif
            @if (filled(site('author_name')))
                <span class="inline-flex items-center gap-1.5">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    مراجعة فنية: <strong class="text-ink">{{ site('author_name') }}</strong>@if (filled(site('author_role'))) — {{ site('author_role') }}@endif
                </span>
            @endif
            <span class="inline-flex items-center gap-1.5">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                {{ $content->readingMinutes }} دقايق قراءة
            </span>
        </div>
    </header>

    {{-- ============ صورة الغلاف ============ --}}
    @if (filled($post->cover))
        <figure class="mx-auto max-w-3xl px-4 mb-8">
            <x-img :src="'images/blog/' . $post->cover" :alt="$post->coverAlt()"
                   :width="1200" :height="675" :lazy="false"
                   class="w-full rounded-2xl border border-line object-cover aspect-video" />
        </figure>
    @endif

    {{-- ============ الجسم: فهرس + متن ============ --}}
    {{-- الفهرس قبل المقال في الـ DOM => بياخد العمود الأول (18rem، يمين الصفحة في RTL) والمقال العمود الواسع.
         من غير فهرس مفيش grid خالص، عشان المقال مايقعش في عمود الـ 18rem. --}}
    <div @class([
        'mx-auto max-w-6xl px-4 pb-4',
        'lg:grid lg:grid-cols-[18rem_1fr] lg:gap-10' => ! empty($content->toc),
    ])>

        {{-- فهرس المحتويات --}}
        @if (! empty($content->toc))
            <aside class="mb-8 lg:mb-0">
                <nav aria-label="فهرس المحتويات"
                     class="lg:sticky lg:top-24 rounded-2xl border border-line bg-surface p-5">
                    <h2 class="text-sm font-extrabold text-ink mb-3 flex items-center gap-2">
                        <svg viewBox="0 0 24 24" class="w-4 h-4 text-brand" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                        محتويات المقال
                    </h2>
                    <ol class="space-y-2 text-sm">
                        @foreach ($content->toc as $item)
                            <li>
                                <a href="#{{ $item['id'] }}"
                                   class="text-muted hover:text-brand transition-colors leading-snug block">{{ $item['text'] }}</a>
                            </li>
                        @endforeach
                    </ol>
                </nav>
            </aside>
        @endif

        {{-- متن المقال --}}
        <article class="min-w-0 max-w-3xl">
            {{-- مقالة مربوطة بماركة منشورة: لينك لصفحة الماركة --}}
            @if ($postBrand = $post->publishedBrand())
                <a href="{{ url('/brands/' . $postBrand->slug) }}" data-post-brand
                   class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-line bg-surface px-5 py-4 font-bold hover:border-brand hover:text-brand transition-colors">
                    <span>كل خدمات {{ $postBrand->name_ar }}</span>
                    <svg viewBox="0 0 24 24" class="w-4 h-4 shrink-0 text-brand" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif
            <div class="article-body">
                {!! $bodyHtml !!}
            </div>

            {{-- خدمة قريبة لخدمة المقال الأساسية (تركيب ↔ فك وتركيب...) --}}
            @php
                $crossArea = \App\Models\Area::query()->published()->get(['id', 'slug', 'name_ar'])
                    ->first(fn ($a) => str_contains($post->slug, $a->slug));
            @endphp
            <x-service-cross-link :service="\App\Support\ArticleLinks::primaryService($post)?->slug" :area="$crossArea" :brand="$post->brand" class="mt-10" />

            {{-- خدمات مناسبة (روابط داخلية) --}}
            @if ($services->isNotEmpty())
                <div class="mt-10 rounded-2xl border border-line bg-surface p-6">
                    <h2 class="text-lg font-extrabold mb-4">خدمات ممكن تهمّك</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($services as $svc)
                            <a href="{{ '/services/' . $svc->slug }}"
                               class="group flex items-center gap-3 rounded-xl border border-line bg-white px-4 py-3 hover:border-brand transition-colors">
                                <span class="shrink-0 w-10 h-10 rounded-lg bg-brand-50 text-brand flex items-center justify-center group-hover:bg-brand group-hover:text-white transition-colors">
                                    <x-service-icon :name="$serviceIcons[$svc->slug] ?? 'maintenance'" />
                                </span>
                                <span class="font-bold leading-snug group-hover:text-brand transition-colors">{{ $svc->name_ar }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- CTA حجز --}}
            <div class="mt-10 rounded-2xl bg-navy text-white p-7 md:p-9 text-center">
                <h2 class="text-2xl md:text-3xl font-extrabold mb-2">محتاج فني تكييفات؟</h2>
                <p class="text-white/80 leading-relaxed mb-6 max-w-xl mx-auto">احجز معاينة وصيانة بأيدي فنيين متخصصين، بأسعار واضحة، والدفع بعد ما الشغل يخلص.</p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ call_href(url('/') . '#booking') }}"
                       class="inline-flex items-center px-6 py-3 rounded-full bg-brand hover:bg-brand-600 text-white font-bold transition-colors">
                        {{ call_label() }}
                    </a>
                    <a href="https://wa.me/{{ \App\Support\Site::whatsappNumber() }}" target="_blank" rel="noopener"
                       class="inline-flex items-center px-6 py-3 rounded-full bg-accent hover:bg-accent-600 text-white font-bold transition-colors">
                        اسأل على واتساب
                    </a>
                </div>
            </div>
        </article>
    </div>

    {{-- ============ مقالات ذات صلة ============ --}}
    @if ($related->isNotEmpty())
        <section class="bg-surface mt-12">
            <div class="mx-auto max-w-6xl px-4 py-12 md:py-16">
                <h2 class="text-2xl md:text-3xl font-extrabold mb-6">مقالات ذات صلة</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $rel)
                        <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white hover:border-brand transition-colors">
                            <a href="{{ route('blog.show', $rel->slug) }}" class="block aspect-video bg-surface overflow-hidden">
                                @if (filled($rel->cover))
                                    <x-img :src="'images/blog/' . $rel->cover" :alt="$rel->coverAlt()" :width="480" :height="270"
                                           class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" />
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-muted" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" class="w-10 h-10 opacity-40" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                                    </div>
                                @endif
                            </a>
                            <div class="p-5">
                                <h3 class="font-bold leading-snug text-pretty">
                                    <a href="{{ route('blog.show', $rel->slug) }}" class="group-hover:text-brand transition-colors line-clamp-2">{{ $rel->title_ar }}</a>
                                </h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
