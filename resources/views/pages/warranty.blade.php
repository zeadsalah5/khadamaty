@extends('layouts.app')

{{--
    صفحة الضمان (/warranty) — بتتفهرس لما النطاق والاستثناءات يتملّوا من الإعدادات (غير كده noindex).
    المحتوى من إعدادات الموقع (warranty_months / warranty_scope / warranty_exclusions)،
    وتحته اختياري: warranty_details (Markdown آمن) وwarranty_faqs (أسئلة + FAQPage schema).
    بدون schema للضمان نفسه. لو النطاق أو الاستثناءات فاضيين بتظهر ملاحظة إنها لسه مش متكتبة.
--}}

@php
    $warrantyReady = filled(site('warranty_scope')) && filled(site('warranty_exclusions'));
    $warrantyFaqs = $warrantyReady
        ? collect((array) site('warranty_faqs', []))
            ->filter(fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null))->values()->all()
        : [];
@endphp

@push('schema')
    @if (! empty($warrantyFaqs))
        <x-schema.faq-page :items="$warrantyFaqs" />
    @endif
@endpush

@section('content')

    <x-breadcrumbs :items="$breadcrumbs" />

    <header class="mx-auto max-w-4xl px-4 pt-6 pb-8">
        <h1 class="text-3xl md:text-4xl font-extrabold mb-3">الضمان على الخدمة</h1>
        <p class="text-muted text-lg leading-relaxed">بنقدّم ضمان على الشغل اللي بننفّذه. التفاصيل تحت.</p>
    </header>

    <x-page-image slug="warranty" alt="الضمان على الخدمة" />

    <section class="mx-auto max-w-4xl px-4 pb-16">
        @php
            $scope = site('warranty_scope');
            $exclusions = site('warranty_exclusions');
            $months = (int) site('warranty_months', 6);
        @endphp

        @if (filled($scope) && filled($exclusions))
            <div class="rounded-2xl border border-accent/30 bg-accent/5 p-6 md:p-8 space-y-5">
                <div class="inline-flex items-center gap-2 rounded-full bg-accent/10 text-accent-600 border border-accent/30 px-4 py-1.5 font-bold">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 8.5 8 11 4.6-2.5 8-6 8-11V5l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    ضمان {{ $months }} شهور
                </div>
                <div>
                    <h2 class="text-xl font-extrabold mb-2">نطاق الضمان</h2>
                    <p class="text-ink leading-loose">{{ $scope }}</p>
                </div>
                <div>
                    <h2 class="text-xl font-extrabold mb-2">الاستثناءات</h2>
                    <p class="text-muted leading-loose">{{ $exclusions }}</p>
                </div>
            </div>

            @if (filled(site('warranty_details')))
                <div class="max-w-3xl article-body mt-10">
                    {!! \App\Support\ArticleContent::fromMarkdown((string) site('warranty_details'))->html !!}
                </div>
            @endif

            @if (! empty($warrantyFaqs))
                <div class="mt-12">
                    <h2 class="text-2xl md:text-3xl font-extrabold mb-6">أسئلة شائعة عن الضمان</h2>
                    <div class="max-w-3xl space-y-3">
                        @foreach ($warrantyFaqs as $faq)
                            <details class="group rounded-xl border border-line bg-white p-5">
                                <summary class="flex items-center justify-between cursor-pointer font-bold text-lg">
                                    {{ $faq['q'] }}
                                    <svg class="faq-icon w-5 h-5 text-brand transition-transform shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </summary>
                                <p class="text-muted leading-relaxed mt-3">{{ inline_md($faq['a']) }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endif
        @else
            <div class="rounded-2xl border border-dashed border-line bg-surface p-6 text-muted leading-relaxed">
                تفاصيل الضمان لسه بتتجهّز. تواصل معانا على {{ site('phone') }} ونوضّحلك تفاصيل الضمان على خدمتك.
            </div>
        @endif
    </section>

@endsection
