@extends('layouts.app')

@php
    // الأسئلة الشائعة — من جدول faqs (fallback للإعدادات). على الرئيسية أول ٤ المفعّلة.
    $faqs = \App\Support\Catalog::homeFaqs(4);

    // slugs الخدمات المنشورة — عشان كروت القسم تربط بصفحات الخدمة الموجودة بس.
    $publishedServiceSlugs = \App\Models\Service::query()->published()->pluck('slug')->all();

    // محتوى الأقسام من الإعدادات/الجداول (كلها لها fallback).
    $serviceSections = (array) site('service_sections', []);
    $howSteps = (array) site('how_steps', []);
    $whyUs = (array) site('why_us', []);
    $packages = \App\Support\Catalog::packages();
    $areas = (array) site('areas', []);

    // ترتيب الأقسام وإظهارها (من الداشبورد) — الأقسام المفعّلة بالترتيب.
    $sections = collect(site('home_sections', []))
        ->filter(fn ($s) => ! empty($s['enabled']) && ! empty($s['key']))
        ->pluck('key')
        ->all();

    // صفحات الإعلانات (/lp/*): نفس تصميم الرئيسية، بمحتوى الخدمة بس — من غير أقسام الخدمات العامة والأسعار.
    $landing = $landing ?? null;
    if ($landing) {
        $sections = array_values(array_diff($sections, ['services_1', 'services_2', 'services_3', 'services_link', 'pricing']));
        if (! empty($landing['faqs'])) {
            $faqs = $landing['faqs'];
        }
    }

    // روابط المناطق المنشورة (تتحوّل للينك في قسم المناطق).
    $areaLinks = \App\Models\Area::query()->published()->pluck('slug', 'name_ar');
    // الماركات المنشورة (من الداشبورد) — روابط داخلية لصفحات الماركات من الرئيسية.
    $brandLinks = \App\Models\Brand::query()->published()->orderBy('name_ar')->pluck('name_ar', 'slug');
@endphp

@push('schema')
    <x-schema.faq-page :items="$faqs" />
    {{-- HowTo: خطوات حجز الخدمة (نفس قسم «إزاي تحجز فني تكييف؟») --}}
    <x-schema.graph :data="[
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => 'إزاي تحجز فني صيانة تكييف من خدماتي',
        'step' => [
            ['@type' => 'HowToStep', 'position' => 1, 'name' => 'احجز', 'text' => 'اتصل أو ابعت على واتساب وقول المنطقة ونوع التكييف وعدد الأجهزة.'],
            ['@type' => 'HowToStep', 'position' => 2, 'name' => 'الفني يوصلك', 'text' => 'فني بيوصلك في نفس اليوم غالباً، يكشف ويقيس ويقولك التكلفة قبل أي شغل.'],
            ['@type' => 'HowToStep', 'position' => 3, 'name' => 'ادفع بعد الشغل', 'text' => 'بعد الصيانة أو الإصلاح بتجرّب التبريد بنفسك، وبعدها تدفع.'],
        ],
    ]" />
@endpush

@section('content')

@foreach ($sections as $key)
    @switch($key)

        @case('hero')
            <x-hero-slider :override="$landing['hero'] ?? null" />
            @if (! $landing)
            {{-- إجابة مباشرة (AEO): مين إحنا وبنعمل إيه وبكام وفين — في فقرة واحدة قابلة للاقتباس --}}
            <section class="mx-auto max-w-4xl px-4 pt-10">
                <p class="text-lg leading-loose text-ink/90 text-center">
                    <strong>خدماتي للتكييفات</strong> بتقدّم صيانة وغسيل وتركيب وإصلاح التكييفات في القاهرة والجيزة:
                    فني بيوصلك البيت في نفس اليوم في أكتر من 20 منطقة، ولكل الماركات زي كاريير وشارب وميديا ويونيون إير.
                    الصيانة والغسيل بالماكينة 450 ج للجهاز و800 ج لجهازين (كل الأسعار والباقات في <a href="{{ url('/prices') }}" class="font-bold text-brand hover:underline">صفحة الأسعار</a>)، وأي إصلاح بتعرف سعره قبل الشغل،
                    والدفع بعد ما الجهاز يشتغل أو الخدمة تتم. بنستقبل الطلبات 24/7{{ \App\Support\Site::phoneDisplay() ? ' على ' . \App\Support\Site::phoneDisplay() : '' }}.
                </p>
            </section>
            @endif
            @break

        @case('visual_services')
            <x-home.visual-services :published-slugs="$publishedServiceSlugs"
                :only="$landing['service_slugs'] ?? null" :title="$landing['services_title'] ?? null" />
            @break

        @case('about')
            <x-home.about-section />
            @break

        @case('services_1')
            @if (isset($serviceSections[0]))
                <x-services-section :section="$serviceSections[0]" :published-slugs="$publishedServiceSlugs" />
            @endif
            @break

        @case('how')
            <section id="how" class="bg-surface scroll-mt-20">
                <div class="mx-auto max-w-6xl px-4 py-16 md:py-20">
                    <div class="max-w-2xl mb-10">
                        <h2 class="text-3xl md:text-4xl font-extrabold mb-3">إزاي تحجز فني تكييف؟</h2>
                        <p class="text-muted text-lg">ثلاث خطوات بسيطة، من غير تعقيد.</p>
                    </div>
                    <ol class="grid gap-6 md:grid-cols-3">
                        @foreach ($howSteps as $i => $step)
                            <li class="relative rounded-2xl bg-white border border-line p-7">
                                <span class="absolute -top-4 start-7 w-9 h-9 rounded-full bg-brand text-white font-bold flex items-center justify-center text-lg">
                                    {{ $i + 1 }}
                                </span>
                                <h3 class="text-xl font-bold mt-3 mb-2">{{ $step['title'] }}</h3>
                                <p class="text-muted leading-relaxed">{{ $step['desc'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
            @break

        @case('services_2')
            @if (isset($serviceSections[1]))
                <x-services-section :section="$serviceSections[1]" :published-slugs="$publishedServiceSlugs" />
            @endif
            @break

        @case('services_3')
            @if (isset($serviceSections[2]))
                <x-services-section :section="$serviceSections[2]" :alt="true" :published-slugs="$publishedServiceSlugs" />
            @endif
            @break

        @case('services_link')
            @if (! empty($publishedServiceSlugs))
                <div class="mx-auto max-w-6xl px-4 -mt-6 pb-4">
                    <a href="{{ route('services.index') }}"
                       class="inline-flex items-center gap-1.5 text-brand font-bold hover:gap-2.5 transition-all">
                        شوف كل الخدمات بالتفصيل
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                </div>
            @endif
            @break

        @case('pricing')
            <section id="pricing" class="mx-auto max-w-6xl px-4 py-16 md:py-20 scroll-mt-20">
                <div class="max-w-2xl mb-10">
                    <h2 class="text-3xl md:text-4xl font-extrabold mb-3">صيانة التكييف بكام؟ الباقات والأسعار</h2>
                    <p class="text-muted text-lg">أسعار واضحة من غير مفاجآت. الأرقام تقديرية وبتتأكد وقت المعاينة.</p>
                </div>
                <div class="grid gap-6 md:grid-cols-3 items-stretch">
                    @foreach ($packages as $pkg)
                        <div class="relative rounded-2xl border p-7 flex flex-col
                                    {{ ! empty($pkg['featured']) ? 'border-brand shadow-xl shadow-brand/10' : 'border-line' }}">
                            @if (! empty($pkg['featured']))
                                <span class="absolute -top-3 end-7 bg-accent text-white text-xs font-bold px-3 py-1 rounded-full">الأكثر طلباً</span>
                            @endif
                            <h3 class="text-xl font-bold mb-1">{{ $pkg['name'] }}</h3>
                            <div class="flex items-end gap-1.5 my-4">
                                <span class="text-4xl font-extrabold text-brand">{{ $pkg['price'] }}</span>
                                <span class="text-muted text-sm mb-1">{{ $pkg['unit'] }}</span>
                            </div>
                            <ul class="space-y-3 text-sm mb-7 flex-1">
                                @foreach ($pkg['features'] as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0 text-accent mt-0.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="#booking"
                               class="block text-center py-3 rounded-full font-bold transition-colors
                                      {{ ! empty($pkg['featured']) ? 'bg-brand hover:bg-brand-600 text-white' : 'border border-line hover:border-brand hover:text-brand' }}">
                                احجز الباقة
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
            @break

        @case('why')
            <section class="bg-navy text-white scroll-mt-20">
                <div class="mx-auto max-w-6xl px-4 py-16 md:py-20">
                    <div class="max-w-2xl mb-10">
                        <h2 class="text-3xl md:text-4xl font-extrabold mb-3">ليه تختارنا؟</h2>
                        <p class="text-white/70 text-lg">حاجات بسيطة بتفرق في تجربتك معانا.</p>
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($whyUs as $item)
                            <div class="rounded-2xl bg-navy-700/60 border border-white/10 p-6">
                                <div class="w-11 h-11 rounded-xl bg-accent/20 text-accent flex items-center justify-center mb-4">
                                    <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                </div>
                                <h3 class="font-bold text-lg mb-1.5">{{ $item['t'] }}</h3>
                                <p class="text-white/70 text-sm leading-relaxed">{{ $item['d'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
            @break

        @case('reviews')
            {{-- آخر 3 تقييمات معتمدة بس (من غير أي تقييم وهمي). الكاش بيتمسح مع أي اعتماد/تعديل في التقييمات. --}}
            @php
                $homeReviews = \App\Support\ContentCache::remember('home.reviews', fn () =>
                    \App\Models\Review::query()->approved()->latest()->take(3)->get(['name', 'area', 'service', 'rating', 'body'])->all());
            @endphp
            <section class="mx-auto max-w-6xl px-4 py-16 md:py-20">
                @if (! empty($homeReviews))
                    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                        <h2 class="text-3xl md:text-4xl font-extrabold">آراء العملاء</h2>
                        <a href="{{ route('reviews') }}" class="inline-flex items-center gap-1.5 text-brand font-bold">
                            كل الآراء واكتب تقييمك
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    </div>
                    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($homeReviews as $review)
                            <li class="rounded-2xl border border-line bg-white p-6">
                                <div class="flex items-center gap-1 text-brand mb-3" role="img" aria-label="{{ $review->rating }} من 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg viewBox="0 0 24 24" class="w-[18px] h-[18px]" fill="{{ $i <= $review->rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                                    @endfor
                                </div>
                                <p class="text-ink/90 leading-relaxed mb-4 break-words line-clamp-5">{{ $review->body }}</p>
                                <div class="text-sm">
                                    <span class="font-bold break-words">{{ $review->name }}</span>
                                    @if ($review->area || $review->service)
                                        <span class="text-muted">— {{ collect([$review->area, $review->service])->filter()->implode(' · ') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                <div class="rounded-2xl border border-dashed border-line bg-surface text-center py-14 px-4">
                    <h2 class="text-2xl md:text-3xl font-extrabold mb-2">آراء العملاء</h2>
                    <p class="text-muted mb-5">بنعرض آراء عملائنا الحقيقية بعد مراجعتها. شوف صفحة الآراء أو كن أول من يقيّمنا.</p>
                    <a href="{{ route('reviews') }}"
                       class="inline-flex items-center gap-1.5 text-brand font-bold hover:gap-2.5 transition-all">
                        صفحة آراء العملاء
                        <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                </div>
                @endif
            </section>
            @break

        @case('areas')
            <section id="areas" class="bg-surface scroll-mt-20">
                <div class="mx-auto max-w-6xl px-4 py-16 md:py-20">
                    <div class="max-w-2xl mb-8">
                        <h2 class="text-3xl md:text-4xl font-extrabold mb-3">بتوصلوا لمنطقتي؟ المناطق اللي بنغطيها</h2>
                        <p class="text-muted text-lg">بنخدم {{ site('areas_label') }} والمناطق المحيطة. مش لاقي منطقتك؟ كلّمنا.</p>
                    </div>

                    {{-- أهم 8 مناطق (مميّزة من الداشبورد)؛ الباقي في «كل مناطق الخدمة» تحت. --}}
                    <ul class="flex flex-wrap gap-2.5">
                        @foreach (\App\Models\Area::featuredList() as $area)
                            <li>
                                <a href="{{ '/areas/' . $area['slug'] }}"
                                   class="inline-block bg-white border border-line rounded-full px-4 py-2 text-sm font-medium hover:border-brand hover:text-brand transition-colors">{{ $area['name'] }}</a>
                            </li>
                        @endforeach
                    </ul>

                    @if ($brandLinks->isNotEmpty())
                        <h3 class="text-lg font-extrabold mt-8 mb-3">صيانة تكييفات الماركات</h3>
                        <ul class="flex flex-wrap gap-2.5">
                            @foreach ($brandLinks as $slug => $name)
                                <li>
                                    <a href="{{ '/brands/' . $slug }}"
                                       class="inline-block bg-white border border-line rounded-full px-4 py-2 text-sm font-medium hover:border-brand hover:text-brand transition-colors">صيانة {{ $name }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @include('pages.partials.hub-link')

                    <div class="flex flex-wrap gap-5 mt-7">
                        <a href="{{ route('areas.index') }}"
                           class="inline-flex items-center gap-1.5 text-brand font-bold hover:gap-2.5 transition-all">
                            كل مناطق الخدمة
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                        <a href="{{ route('brands.index') }}"
                           class="inline-flex items-center gap-1.5 text-brand font-bold hover:gap-2.5 transition-all">
                            بنصلّح كل الماركات
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    </div>
                </div>
            </section>
            @break

        @case('faq')
            <section id="faq" class="mx-auto max-w-6xl px-4 py-16 md:py-20 scroll-mt-20">
                <div class="max-w-2xl mb-10">
                    <h2 class="text-3xl md:text-4xl font-extrabold mb-3">أسئلة شائعة عن صيانة التكييف</h2>
                    <p class="text-muted text-lg">أكتر أسئلة بتتسأل. مش لاقي إجابتك؟ ابعتلنا واتساب.</p>
                </div>
                <div class="max-w-3xl space-y-3">
                    @foreach ($faqs as $faq)
                        <details class="group rounded-xl border border-line bg-white p-5">
                            <summary class="flex items-center justify-between cursor-pointer font-bold text-lg">
                                {{ $faq['q'] }}
                                <svg class="faq-icon w-5 h-5 text-brand transition-transform shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <p class="text-muted leading-relaxed mt-3">{{ inline_md($faq['a']) }}</p>
                        </details>
                    @endforeach
                </div>
                <a href="{{ route('faq') }}"
                   class="inline-flex items-center gap-1.5 mt-6 text-brand font-bold hover:gap-2.5 transition-all">
                    شوف كل الأسئلة الشائعة
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            </section>
            @break

        @case('booking')
            <section id="booking" class="bg-navy scroll-mt-20">
                <div class="mx-auto max-w-4xl px-4 py-16 md:py-20">
                    <x-booking-form :show-appliance="false" />
                </div>
            </section>
            @break

    @endswitch
@endforeach

@endsection
