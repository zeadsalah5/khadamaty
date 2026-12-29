@extends('layouts.app')

{{--
    صفحة (ماركة × خدمة) — المرحلة K1 (SEO عضوي).
    متغيرات: $page, $brand, $service, $title, $canonical, $serviceIcon,
             $bookingService, $areas, $brandPath, $servicePath, $breadcrumbs
    قاعدة إلزامية: توضيح الاستقلال (مش توكيل) أعلى الصفحة + في الأسئلة + في فوتر الصفحة.
    مفيش لوجو رسمي ولا "خدمة عملاء {ماركة}" ولا رقم وكيل.
--}}

@push('schema')
    <x-schema.service
        :name="$page->h1"
        :description="$page->seo_description ?: $service->excerpt"
        :url="$canonical"
        :areaServed="$areas->pluck('name_ar')->all() ?: null"
        :priceNote="$page->price_note" />

    @if (! empty($page->faqs))
        <x-schema.faq-page :items="$page->faqs" />
    @endif
@endpush

@section('content')

    {{-- ============ الهيرو ============ --}}
    <x-breadcrumbs :items="$breadcrumbs" />

    <header class="mx-auto max-w-6xl px-4 pt-6 pb-10 md:pb-12">
        <div class="flex items-start gap-4 md:gap-5">
            <div class="shrink-0 w-14 h-14 md:w-16 md:h-16 rounded-2xl bg-brand-50 text-brand flex items-center justify-center">
                <x-service-icon :name="$serviceIcon" class="w-8 h-8 md:w-9 md:h-9" />
            </div>
            <div class="min-w-0">
                <p class="text-muted font-semibold mb-1">{{ $service->name_ar }} {{ $brand->name_ar }}</p>
                <h1 class="text-3xl md:text-4xl font-extrabold mb-3">{{ $title }}</h1>
                @if ($service->excerpt)
                    <p class="text-muted text-lg leading-relaxed max-w-2xl">{{ $service->excerpt }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-3 mt-7">
            <a href="#booking"
               class="inline-flex items-center px-6 py-3 rounded-full bg-brand hover:bg-brand-600 text-white font-bold transition-colors">
                احجز فني
            </a>
            @if (\App\Support\Site::hasPhone())
            <a href="tel:{{ \App\Support\Site::phoneTel() ?? \App\Support\Site::phoneDisplay() }}"
               class="inline-flex items-center gap-2 px-6 py-3 rounded-full border border-line hover:border-brand hover:text-brand font-bold transition-colors">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.2 2.5.57 3.6a1 1 0 0 1-.25 1l-2.2 2.2Z"/></svg>
                اتصل: {{ \App\Support\Site::phoneDisplay() }}
            </a>
            @endif
            @if (\App\Support\Site::hasWhatsapp())
            <a href="https://wa.me/{{ \App\Support\Site::whatsappNumber() }}" target="_blank" rel="noopener"
               class="inline-flex items-center px-6 py-3 rounded-full border border-line hover:border-accent hover:text-accent font-bold transition-colors">
                اسأل على واتساب
            </a>
            @endif
        </div>
    </header>

    {{-- ============ صورة الصفحة (تتخفى لو مفيش صورة مرفوعة) — زي صورة الخدمة ============ --}}
    @if ($page->imageUrl())
        <x-cover-image :src="$page->imageUrl()" :alt="filled($page->image_alt) ? $page->image_alt : $title" :eager="true" />
    @endif

    {{-- ============ المقدمة ============ --}}
    @if (filled($page->intro))
        <section class="mx-auto max-w-6xl px-4 pb-4">
            {{-- Markdown آمن: جداول وعناوين وقوايم ولينكات بتتعرض صح --}}
            <div class="max-w-3xl article-body">
                {!! \App\Support\ArticleContent::fromMarkdown((string) $page->intro)->html !!}
            </div>
        </section>
    @endif

    {{-- ============ الأعطال الشائعة / أخطاء التركيب ============ --}}
    @php $isInstall = \Illuminate\Support\Str::contains($service->slug, 'install'); @endphp
    @if (! empty($page->common_faults))
        <section class="bg-surface scroll-mt-20 mt-10">
            <div class="mx-auto max-w-6xl px-4 py-12 md:py-16">
                <div class="max-w-2xl mb-6">
                    <h2 class="text-2xl md:text-3xl font-extrabold mb-2">{{ $isInstall ? 'أخطاء التركيب اللي بنتجنبها' : 'أعطال ' . $brand->name_ar . ' الشائعة اللي بنتعامل معاها' }}</h2>
                    <p class="text-muted leading-relaxed">بنكشف ونحدد السبب الحقيقي قبل أي إصلاح، ومن غير ما نغيّر قطع من غير داعي.</p>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($page->common_faults as $fault)
                        <li class="flex items-start gap-3 rounded-xl bg-white border border-line px-5 py-4">
                            <span class="shrink-0 w-6 h-6 rounded-full bg-brand-50 text-brand flex items-center justify-center mt-0.5" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                            </span>
                            <span class="leading-relaxed">{{ inline_md($fault) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============ الأعراض ============ --}}
    @if (! empty($page->symptoms))
        <section class="mx-auto max-w-6xl px-4 py-12 md:py-16">
            <div class="max-w-2xl mb-6">
                <h2 class="text-2xl md:text-3xl font-extrabold mb-2">الأعراض اللي بتقولك إنك محتاج الخدمة دي</h2>
                <p class="text-muted leading-relaxed">لو لاقيت واحدة أو أكتر من دي في جهاز {{ $brand->name_ar }}، يبقى الوقت مناسب تكلّمنا.</p>
            </div>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($page->symptoms as $symptom)
                    <li class="flex items-start gap-3 rounded-xl bg-white border border-line px-5 py-4">
                        <span class="shrink-0 w-6 h-6 rounded-full bg-brand-50 text-brand flex items-center justify-center mt-0.5" aria-hidden="true">
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                        </span>
                        <span class="leading-relaxed text-sm">{{ inline_md($symptom) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ============ إزاي بنشتغل ============ --}}
    @if (! empty($page->steps))
        <section class="bg-surface scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 py-12 md:py-16">
                <h2 class="text-2xl md:text-3xl font-extrabold mb-8">إزاي بنشتغل</h2>
                <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($page->steps as $i => $step)
                        <li class="relative rounded-2xl bg-white border border-line p-6">
                            <span class="absolute -top-4 start-6 w-9 h-9 rounded-full bg-brand text-white font-bold flex items-center justify-center text-lg">
                                {{ $i + 1 }}
                            </span>
                            <h3 class="text-lg font-bold mt-3 mb-2">{{ $step['title'] ?? '' }}</h3>
                            <p class="text-muted text-sm leading-relaxed">{{ $step['desc'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- ============ المدة والسعر (يملأها صاحب الموقع) ============ --}}
    @php
        // ملاحظات اختيارية: لو فيها TODO (تذكير لصاحب الموقع) متظهرش للزائر.
        $priceNote = public_note($page->price_note);
        $durationNote = public_note($page->duration_note);
    @endphp
    @if ($priceNote || $durationNote)
        <section class="mx-auto max-w-6xl px-4 py-12 md:py-16">
            <div class="grid gap-4 sm:grid-cols-2 max-w-3xl">
                @if ($priceNote)
                    <div class="rounded-2xl border border-dashed border-line bg-surface p-6">
                        <h2 class="text-sm font-bold text-muted mb-1">السعر</h2>
                        <p class="text-ink leading-relaxed">{{ $priceNote }}</p>
                        <p class="text-xs text-muted mt-2">السعر النهائي بيتأكد وقت المعاينة قبل أي شغل.</p>
                    </div>
                @endif
                @if ($durationNote)
                    <div class="rounded-2xl border border-dashed border-line bg-surface p-6">
                        <h2 class="text-sm font-bold text-muted mb-1">المدة التقريبية</h2>
                        <p class="text-ink leading-relaxed">{{ $durationNote }}</p>
                        <p class="text-xs text-muted mt-2">بتختلف حسب حالة الجهاز وعددها.</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ خدمة قريبة لنفس الماركة ============ --}}
    <div class="mx-auto max-w-6xl px-4 pt-10">
        <x-service-cross-link :service="$service->slug" :brand="$brand" class="max-w-3xl" />
    </div>

    {{-- ============ الأسئلة الشائعة ============ --}}
    @if (! empty($page->faqs))
        <section class="mx-auto max-w-6xl px-4 py-12 md:py-16">
            <h2 class="text-2xl md:text-3xl font-extrabold mb-6">أسئلة شائعة عن {{ $title }}</h2>
            <div class="max-w-3xl space-y-3">
                @foreach ($page->faqs as $faq)
                    <details class="group rounded-xl border border-line bg-white p-5">
                        <summary class="flex items-center justify-between cursor-pointer font-bold text-lg">
                            {{ $faq['q'] ?? '' }}
                            <svg class="faq-icon w-5 h-5 text-brand transition-transform shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p class="text-muted leading-relaxed mt-3">{{ inline_md($faq['a'] ?? '') }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ مناطق الخدمة + روابط داخلية ============ --}}
    <section class="bg-surface scroll-mt-20">
        <div class="mx-auto max-w-6xl px-4 py-12 md:py-16">
            <div class="grid gap-8 lg:grid-cols-2">
                @if ($areas->isNotEmpty())
                    <div>
                        <h2 class="text-xl md:text-2xl font-extrabold mb-2">بنصلّح {{ $brand->name_ar }} في منطقتك</h2>
                        <p class="text-muted leading-relaxed mb-4">بنغطّي {{ site('areas_label') }} والمناطق المحيطة. اختر منطقتك واعرف التفاصيل.</p>
                        <ul class="flex flex-wrap gap-2.5">
                            @foreach ($areas as $area)
                                <li>
                                    <a href="{{ '/areas/' . $area->slug }}"
                                       class="inline-block bg-white border border-line rounded-full px-4 py-2 text-sm font-medium hover:border-brand hover:text-brand transition-colors">
                                        {{ $area->name_ar }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h2 class="text-xl md:text-2xl font-extrabold mb-2">تفاصيل أكتر</h2>
                    <p class="text-muted leading-relaxed mb-4">اعرف كل خدماتنا لتكييفات {{ $brand->name_ar }}، أو تفاصيل خدمة {{ $service->name_ar }} على كل الماركات.</p>
                    <ul class="space-y-2">
                        <li>
                            <a href="{{ $brandPath }}" class="inline-flex items-center gap-1.5 text-brand font-bold text-sm hover:gap-2.5 transition-all">
                                صفحة {{ $brand->name_ar }} وكل خدماتها
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            </a>
                        </li>
                        <li>
                            <a href="{{ $servicePath }}" class="inline-flex items-center gap-1.5 text-brand font-bold text-sm hover:gap-2.5 transition-all">
                                {{ $service->name_ar }} لكل الماركات
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ فورم الحجز ============ --}}
    <section id="booking" class="bg-navy scroll-mt-20 mt-6">
        <div class="mx-auto max-w-4xl px-4 py-16 md:py-20">
            <x-booking-form
                :heading="'احجز ' . $title"
                sub="قولنا بياناتك والمنطقة والوقت المناسب، وهنتواصل معاك نأكد المعاد والسعر التقريبي."
                :service="$bookingService"
                :brand="$brand->name_ar"
                :show-appliance="false" />
        </div>
    </section>

@endsection
