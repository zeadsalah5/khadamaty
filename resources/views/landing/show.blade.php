@extends('layouts.landing')

{{--
    صفحة إعلان (Google Ads). متغيرات: $page, $cfg, $headline, $area, $image, $steps, $reviews, $areas
    كل زرار هنا «اتصال» أو «واتساب» — مفيش لينكات بتطلّع العميل برّه الصفحة.
--}}

@php
    $tel = \App\Support\Site::phoneTel();
    $phone = \App\Support\Site::phoneDisplay();
    $wa = \App\Support\Site::whatsappNumber();
    $callIcon = '<svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.2 2.5.57 3.6a1 1 0 0 1-.25 1l-2.2 2.2Z"/></svg>';
@endphp

@section('content')
    {{-- ============ الهيدر: لوجو + الرقم ============ --}}
    <header class="border-b border-line bg-white">
        <div class="mx-auto max-w-5xl px-4 h-16 flex items-center justify-between gap-3">
            <x-logo />
            @if ($tel)
                <a href="tel:{{ $tel }}" class="inline-flex items-center gap-2 rounded-full bg-brand hover:bg-brand-600 text-white font-extrabold px-4 py-2 text-sm md:text-base transition-colors" dir="ltr">
                    {!! $callIcon !!} {{ $phone }}
                </a>
            @endif
        </div>
    </header>

    {{-- ============ الهيرو: العنوان + الرقم على الزرار ============ --}}
    <section class="relative overflow-hidden bg-navy text-white">
        @if ($image)
            <img src="{{ $image }}" alt="" aria-hidden="true" width="1200" height="800" fetchpriority="high"
                 class="absolute inset-0 w-full h-full object-cover opacity-30">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/80 to-navy/40" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-5xl px-4 py-12 md:py-20">
            <p class="text-white/75 font-bold mb-3">{{ $cfg['eyebrow'] }}</p>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight text-balance max-w-3xl">{{ $headline }}</h1>
            <p class="mt-4 text-white/85 text-lg leading-relaxed max-w-2xl">{{ $cfg['sub'] }}</p>

            <div class="mt-8 flex flex-col sm:flex-row gap-3 max-w-xl">
                @if ($tel)
                    <a href="tel:{{ $tel }}" class="flex-1 inline-flex items-center justify-center gap-3 rounded-2xl bg-brand hover:bg-brand-600 text-white font-extrabold text-xl md:text-2xl px-6 py-4 shadow-xl shadow-brand/30 transition-colors">
                        {!! $callIcon !!}
                        <span>اتصل: <span dir="ltr">{{ $phone }}</span></span>
                    </a>
                @endif
                @if ($wa)
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-2 rounded-2xl bg-accent hover:bg-accent-600 text-white font-bold text-lg px-6 py-4 transition-colors">
                        واتساب
                    </a>
                @endif
            </div>

            <ul class="mt-8 grid gap-2.5 sm:grid-cols-2 max-w-2xl">
                @foreach ($cfg['points'] as $point)
                    <li class="flex items-center gap-2.5 font-semibold">
                        <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0 text-accent" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ============ الخدمات: «اضغط للاتصال» تحت كل واحدة ============ --}}
    <section class="mx-auto max-w-5xl px-4 py-12 md:py-16">
        <h2 class="text-2xl md:text-3xl font-extrabold mb-6">{{ $area ? 'بنيجي لحد عندك في ' . $area->name_ar : 'إحنا بنعمل إيه' }}</h2>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($cfg['cards'] as $card)
                <div class="flex flex-col rounded-2xl border border-line bg-white p-6">
                    <h3 class="text-lg font-extrabold mb-1.5">{{ $card['t'] }}</h3>
                    <p class="text-muted leading-relaxed flex-1">{{ $card['d'] }}</p>
                    @if ($tel)
                        <a href="tel:{{ $tel }}" class="mt-5 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-50 text-brand hover:bg-brand hover:text-white font-bold py-3 transition-colors">
                            {!! $callIcon !!} اضغط للاتصال
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ إزاي بنشتغل ============ --}}
    <section class="bg-surface">
        <div class="mx-auto max-w-5xl px-4 py-12 md:py-16">
            <h2 class="text-2xl md:text-3xl font-extrabold mb-6">3 خطوات وخلاص</h2>
            <ol class="grid gap-4 md:grid-cols-3">
                @foreach ($steps as $i => $step)
                    <li class="rounded-2xl bg-white border border-line p-6">
                        <span class="inline-flex w-9 h-9 items-center justify-center rounded-full bg-navy text-white font-extrabold mb-3">{{ $i + 1 }}</span>
                        <h3 class="font-extrabold text-lg mb-1">{{ $step['t'] }}</h3>
                        <p class="text-muted leading-relaxed">{{ $step['d'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ============ آراء حقيقية معتمدة (لو موجودة) ============ --}}
    @if (! empty($reviews))
        <section class="mx-auto max-w-5xl px-4 py-12 md:py-16">
            <h2 class="text-2xl md:text-3xl font-extrabold mb-6">عملاء جرّبونا</h2>
            <ul class="grid gap-4 md:grid-cols-3">
                @foreach ($reviews as $review)
                    <li class="rounded-2xl border border-line bg-white p-6">
                        <div class="flex gap-1 text-brand mb-3" role="img" aria-label="{{ $review->rating }} من 5">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg viewBox="0 0 24 24" class="w-[18px] h-[18px]" fill="{{ $s <= $review->rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                            @endfor
                        </div>
                        <p class="leading-relaxed mb-3 line-clamp-5 break-words">{{ $review->body }}</p>
                        <p class="text-sm font-bold">{{ $review->name }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ============ المناطق + آخر دعوة للاتصال ============ --}}
    <section class="bg-navy text-white">
        <div class="mx-auto max-w-5xl px-4 py-12 md:py-16 text-center">
            <h2 class="text-2xl md:text-3xl font-extrabold mb-3">كلّمنا دلوقتي والفني يتحرّك لك</h2>
            @if (! empty($areas))
                <p class="text-white/70 leading-relaxed max-w-2xl mx-auto mb-7">
                    بنغطي {{ collect($areas)->pluck('name')->implode('، ') }} وباقي مناطق القاهرة والجيزة.
                </p>
            @endif
            @if ($tel)
                <a href="tel:{{ $tel }}" class="inline-flex items-center justify-center gap-3 rounded-2xl bg-brand hover:bg-brand-600 text-white font-extrabold text-xl md:text-2xl px-8 py-4 shadow-xl transition-colors">
                    {!! $callIcon !!}
                    <span>اتصل: <span dir="ltr">{{ $phone }}</span></span>
                </a>
            @endif
        </div>
    </section>
@endsection
