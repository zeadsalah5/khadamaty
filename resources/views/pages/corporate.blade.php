@extends('layouts.app')

{{--
    عقود الشركات (/corporate-ac-contracts) — كل النصوص والأسعار من «الإعدادات ← صفحة عقود الشركات».
    الحاسبة بتظهر بس لما $calcReady (فيه سعر زيارة لنوع واحد على الأقل)؛ غير كده الصفحة فيها فورم طلب العرض بس.
    الفورم بيبعت لـ corporate.quote وبيتسجل في الحجوزات (kind = corporate). أخطاؤه في error bag «corporate».
--}}

@php
    use App\Support\CorporateContracts;

    $types     = CorporateContracts::unitTypes();
    $freqs     = CorporateContracts::frequencies();
    $slasAll   = CorporateContracts::slaOptions();
    $slas      = CorporateContracts::pricedSlaOptions();
    $vat       = CorporateContracts::vatRate();
    $minUnits  = CorporateContracts::minUnits();
    $tiers     = CorporateContracts::discountTiers();
    $allTypes  = CorporateContracts::UNIT_TYPES;
    $errs      = $errors->getBag('corporate');
    // نفس رقم الواتساب المنضّف اللي بيستخدمه باقي الموقع (الزرار العايم والفوتر).
    $waNum     = \App\Support\Site::whatsappNumber();
    $wa        = filled($waNum) ? 'https://wa.me/' . $waNum : null;
    $asList    = fn ($v) => collect((array) $v)->map(fn ($i) => is_array($i) ? ($i['text'] ?? '') : (string) $i)->map('trim')->filter()->values();
    $trust     = $asList(site('corp_trust'));
    $sectors   = $asList(site('corp_sectors'));
    $features  = collect((array) site('corp_features'))->filter(fn ($f) => filled($f['title'] ?? null) && filled($f['text'] ?? null))->values();
    $steps     = collect((array) site('corp_steps'))->filter(fn ($s) => filled($s['title'] ?? null))->values();
    $faqs      = collect((array) site('corp_faqs'))->filter(fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null))->values()->all();
    $adsId     = trim((string) site('google_ads_id'));
    $adsLabel  = trim((string) site('corp_ads_quote_label'));
    // كلاسات كاملة (مش متركّبة) عشان Tailwind يولّدها.
    $smCols    = [1 => 'sm:grid-cols-1', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3'];
    $mdCols    = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'];
    $input     = 'w-full rounded-xl border border-line px-4 py-3 bg-white focus:border-brand focus:ring-2 focus:ring-brand/20 outline-none';
@endphp

@push('schema')
    @include('pages.partials.corporate-schema', ['faqs' => $faqs])
@endpush

@section('content')

<x-breadcrumbs :items="$breadcrumbs" />

{{-- ============ الافتتاحية ============ --}}
@php
    // صورة الغلاف (corp_cover) — بتظهر بس لو اترفعت؛ الـ alt من corp_cover_alt وإلا العنوان.
    $corpCover = filled(site('corp_cover')) ? \Illuminate\Support\Facades\Storage::disk('corporate')->url(site('corp_cover')) : null;
    $corpCoverAlt = trim((string) site('corp_cover_alt')) ?: (string) site('corp_title');
@endphp
<header class="mx-auto max-w-5xl px-4 pt-6 pb-10 @if ($corpCover) grid gap-8 md:grid-cols-2 md:items-center lg:gap-10 @endif">
    <div>
    @if (filled(site('corp_eyebrow')))
        <p class="inline-flex rounded-full bg-brand-50 text-brand font-bold text-sm px-4 py-1.5 mb-4">{{ site('corp_eyebrow') }}</p>
    @endif
    <h1 class="text-3xl md:text-5xl font-extrabold leading-tight mb-4 max-w-3xl text-balance">{{ site('corp_title') }}</h1>
    @if (filled(site('corp_subtitle')))
        <p class="text-muted text-lg leading-relaxed max-w-2xl">{{ site('corp_subtitle') }}</p>
    @endif

    <div class="mt-7 flex flex-wrap gap-3">
        <a href="{{ $calcReady ? '#calculator' : '#quote' }}"
           class="inline-flex items-center justify-center px-7 py-3.5 rounded-full bg-brand hover:bg-brand-600 text-white font-extrabold text-lg transition-colors">
            {{ $calcReady ? 'احسب تكلفة العقد' : 'اطلب عرض سعر' }}
        </a>
        @if ($wa)
            <a href="{{ $wa }}" target="_blank" rel="noopener"
               class="inline-flex items-center justify-center px-7 py-3.5 rounded-full border-2 border-accent text-accent-600 hover:bg-accent hover:text-white font-extrabold text-lg transition-colors">
                كلّمنا على واتساب
            </a>
        @endif
    </div>

    @if ($trust->isNotEmpty())
        <ul class="mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2 max-w-3xl">
            @foreach ($trust as $point)
                <li class="flex items-start gap-2.5 font-semibold">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 mt-0.5 shrink-0 text-accent" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7"/></svg>
                    {{ $point }}
                </li>
            @endforeach
        </ul>
    @endif
    </div>

    @if ($corpCover)
        <div class="overflow-hidden rounded-3xl border border-line bg-surface" data-corp-cover>
            <img src="{{ $corpCover }}" alt="{{ $corpCoverAlt }}" width="1280" height="720"
                 style="aspect-ratio:16/9" loading="eager" fetchpriority="high" decoding="async"
                 class="block w-full h-auto object-cover">
        </div>
    @endif
</header>

{{-- ============ الحاسبة (بتظهر بس لما الأسعار تتملي) ============ --}}
@if ($calcReady)
<section id="calculator" class="bg-surface scroll-mt-20">
    <div class="mx-auto max-w-5xl px-4 py-14">
        <h2 class="text-2xl md:text-3xl font-extrabold mb-2">احسب تكلفة العقد السنوي</h2>
        <p class="text-muted text-lg mb-8 max-w-2xl">اكتب عدد الأجهزة من كل نوع، واختار دورية الزيارات{{ $slas ? ' ووقت الاستجابة' : '' }}. الرقم بيتحدّث وإنت بتكتب.</p>

        <div class="grid gap-6 lg:grid-cols-[1fr_22rem] items-start"
             data-corp-calc
             data-corp-config="{{ json_encode(CorporateContracts::clientConfig(), JSON_UNESCAPED_UNICODE) }}">

            <div class="rounded-3xl border border-line bg-white p-6 md:p-8 space-y-8">
                <fieldset>
                    <legend class="font-extrabold text-lg mb-4">عدد الأجهزة</legend>
                    <div class="space-y-4">
                        @foreach ($types as $t)
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line pb-4 last:border-0 last:pb-0">
                                <div class="flex-1 min-w-[12rem]">
                                    <label for="calc-{{ $t['key'] }}" class="font-bold">{{ $t['label'] }}</label>
                                    <p class="text-sm text-muted">{{ number_format($t['rate']) }} ج.م للزيارة{{ $t['desc'] !== '' ? ' — ' . $t['desc'] : '' }}</p>
                                </div>
                                <input id="calc-{{ $t['key'] }}" type="number" inputmode="numeric" min="0" max="{{ CorporateContracts::MAX_UNITS_PER_TYPE }}" step="1"
                                       data-corp-unit="{{ $t['key'] }}" placeholder="0" autocomplete="off"
                                       class="w-28 shrink-0 rounded-xl border border-line px-3 py-3 bg-white text-center text-lg font-bold focus:border-brand focus:ring-2 focus:ring-brand/20 outline-none">
                            </div>
                        @endforeach
                    </div>
                    @if ($tiers)
                        <p class="mt-4 text-sm text-muted">
                            خصم الكمية:
                            @foreach ($tiers as $tier)
                                {{ $tier['percent'] + 0 }}% من {{ $tier['min_units'] }} جهاز{{ $loop->last ? '.' : '،' }}
                            @endforeach
                        </p>
                    @endif
                </fieldset>

                <fieldset>
                    <legend class="font-extrabold text-lg mb-4">دورية الزيارات</legend>
                    <div class="grid gap-3 {{ $smCols[min(count($freqs), 3)] }}">
                        @foreach ($freqs as $i => $f)
                            <label class="relative flex flex-col gap-1 rounded-2xl border-2 border-line p-4 cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-50/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand/40">
                                <input type="radio" name="calc_frequency" value="{{ $i }}" data-corp-freq class="sr-only" @checked($i === min(1, count($freqs) - 1))>
                                <span class="font-extrabold">{{ $f['label'] }}</span>
                                <span class="text-sm text-muted">{{ $f['visits'] }} {{ $f['visits'] > 10 ? 'زيارة' : 'زيارات' }} في السنة</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($slas)
                    <fieldset>
                        <legend class="font-extrabold text-lg mb-4">وقت الاستجابة للأعطال</legend>
                        <div class="space-y-2">
                            @foreach ($slas as $i => $o)
                                <label class="flex items-center justify-between gap-3 rounded-xl border-2 border-line px-4 py-3 cursor-pointer has-[:checked]:border-brand has-[:checked]:bg-brand-50/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand/40">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="calc_sla" value="{{ $i }}" data-corp-sla class="accent-[var(--color-brand)] w-4 h-4" @checked($i === 0)>
                                        <span class="font-bold">{{ $o['label'] }}</span>
                                    </span>
                                    <span class="text-sm text-muted">{{ $o['percent'] > 0 ? '+' . ($o['percent'] + 0) . '%' : 'من غير زيادة' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            </div>

            {{-- لوحة النتيجة — بتفضل ظاهرة جنب المدخلات على الكمبيوتر --}}
            <aside class="lg:sticky lg:top-24 rounded-3xl bg-navy text-white p-6 md:p-7" aria-live="polite" aria-label="تقدير تكلفة العقد">
                <p class="text-white/70 font-semibold">التكلفة السنوية التقديرية</p>
                <p class="text-4xl font-extrabold mt-1 tabular-nums" data-corp-out="annual_total">—</p>
                <p class="text-sm text-white/60 mt-1" data-corp-vat-note>{{ $vat > 0 ? 'شامل ضريبة القيمة المضافة ' . ($vat + 0) . '%' : '' }}</p>

                <dl class="mt-6 space-y-2.5 text-sm border-t border-white/15 pt-5">
                    <div class="flex justify-between gap-3"><dt class="text-white/70">تكلفة الزيارة الواحدة</dt><dd class="font-bold tabular-nums" data-corp-out="per_visit">—</dd></div>
                    <div class="flex justify-between gap-3" data-corp-row="discount" hidden><dt class="text-white/70">خصم الكمية</dt><dd class="font-bold tabular-nums" data-corp-out="discount">—</dd></div>
                    @if ($vat > 0)
                        <div class="flex justify-between gap-3"><dt class="text-white/70">قبل الضريبة</dt><dd class="font-bold tabular-nums" data-corp-out="annual_net">—</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-white/70">الشهري المكافئ</dt><dd class="font-bold tabular-nums" data-corp-out="monthly">—</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-white/70">للجهاز في الشهر</dt><dd class="font-bold tabular-nums" data-corp-out="monthly_per_unit">—</dd></div>
                </dl>

                <p class="mt-4 text-sm font-semibold text-amber-300" data-corp-min-warning hidden>
                    عقود الشركات بتبدأ من {{ $minUnits }} أجهزة. لعدد أقل، <a href="/request-service" class="underline">احجز فني من هنا</a>.
                </p>

                <a href="#quote" data-corp-to-quote
                   class="mt-6 flex items-center justify-center px-6 py-3.5 rounded-full bg-brand hover:bg-brand-600 text-white font-extrabold transition-colors">
                    اطلب العرض بالأرقام دي
                </a>
                @if (filled(site('corp_note')))
                    <p class="mt-3 text-xs text-white/60 leading-relaxed">{{ site('corp_note') }}</p>
                @endif
            </aside>
        </div>
    </div>
</section>
@endif

{{-- ============ فورم طلب العرض ============ --}}
<section id="quote" class="scroll-mt-20 {{ $calcReady ? '' : 'bg-surface' }}">
    <div class="mx-auto max-w-3xl px-4 py-14">
        <h2 class="text-2xl md:text-3xl font-extrabold mb-2">{{ site('corp_quote_title') }}</h2>
        @if (filled(site('corp_quote_sub')))
            <p class="text-muted text-lg mb-8">{{ site('corp_quote_sub') }}</p>
        @endif

        @if (session('corporate_success'))
            <div class="mb-6 rounded-xl bg-accent/10 border border-accent/30 text-accent-600 px-5 py-4 font-semibold" role="status">
                {{ session('corporate_success') }}
            </div>
            <script>
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({event: 'b2b_quote_submitted'});
                if (typeof window.gtag === 'function') {
                    window.gtag('event', 'b2b_quote_submitted');
                    @if ($adsId !== '' && $adsLabel !== '')
                        window.gtag('event', 'conversion', {send_to: @json($adsId . '/' . $adsLabel)});
                    @endif
                }
            </script>
        @endif

        @if ($errs->any())
            <div class="mb-6 rounded-xl bg-brand/10 border border-brand/30 text-brand px-5 py-4 font-semibold" role="alert">
                <p>الطلب ماتبعتش — صلّح البيانات دي وابعته تاني:</p>
                <ul class="mt-2 list-disc ps-5 text-sm font-normal">
                    @foreach ($errs->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('corporate.quote') }}" class="rounded-3xl border border-line bg-white p-6 md:p-8 grid gap-5 sm:grid-cols-2" novalidate data-corp-quote>
            @csrf
            <div class="hidden" aria-hidden="true">
                <label>لو إنت إنسان سيب الخانة دي فاضية <input type="text" name="website" tabindex="-1" autocomplete="off" value=""></label>
            </div>
            <input type="hidden" name="source_url" value="{{ old('source_url', url()->current()) }}">
            <input type="hidden" name="sla" value="{{ old('sla') }}" data-corp-sync="sla">

            <div>
                <label for="q-company" class="block text-sm font-semibold mb-1.5">اسم الشركة <span class="text-brand">*</span></label>
                <input id="q-company" name="company" type="text" required autocomplete="organization" value="{{ old('company') }}"
                       class="{{ $input }} @if ($errs->has('company')) border-brand @endif">
            </div>
            <div>
                <label for="q-name" class="block text-sm font-semibold mb-1.5">اسم المسؤول <span class="text-brand">*</span></label>
                <input id="q-name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}"
                       class="{{ $input }} @if ($errs->has('name')) border-brand @endif">
            </div>
            <div>
                <label for="q-role" class="block text-sm font-semibold mb-1.5">الوظيفة <span class="text-muted font-normal">(اختياري)</span></label>
                <input id="q-role" name="contact_role" type="text" autocomplete="organization-title" value="{{ old('contact_role') }}"
                       placeholder="مثلاً: مدير المرافق، المشتريات، الشؤون الإدارية…" class="{{ $input }}">
            </div>
            <div>
                <label for="q-phone" class="block text-sm font-semibold mb-1.5">رقم الموبايل أو الواتساب <span class="text-brand">*</span></label>
                <input id="q-phone" name="phone" type="tel" required inputmode="numeric" autocomplete="tel" value="{{ old('phone') }}"
                       placeholder="مثلاً: 01xxxxxxxxx" class="{{ $input }} @if ($errs->has('phone')) border-brand @endif">
            </div>
            <div class="sm:col-span-2">
                <label for="q-area" class="block text-sm font-semibold mb-1.5">المنطقة <span class="text-brand">*</span></label>
                <input id="q-area" name="area" type="text" required autocomplete="address-level2" value="{{ old('area') }}"
                       placeholder="مثلاً: التجمع الخامس، العاصمة الإدارية، الساحل الشمالي…" class="{{ $input }} @if ($errs->has('area')) border-brand @endif">
            </div>

            <fieldset class="sm:col-span-2">
                <legend class="block text-sm font-semibold mb-1.5">عدد الأجهزة <span class="text-brand">*</span></legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($allTypes as $key => $label)
                        <label class="block">
                            <span class="block text-sm text-muted mb-1">{{ $label }}</span>
                            <input name="units[{{ $key }}]" type="number" inputmode="numeric" min="0" max="{{ CorporateContracts::MAX_UNITS_PER_TYPE }}"
                                   value="{{ old('units.' . $key) }}" placeholder="0" autocomplete="off" data-corp-sync="unit-{{ $key }}"
                                   class="{{ $input }} text-center @if ($errs->has('units') || $errs->has('units.' . $key)) border-brand @endif">
                        </label>
                    @endforeach
                </div>
            </fieldset>

            @if ($freqs)
                <div class="sm:col-span-2">
                    <label for="q-frequency" class="block text-sm font-semibold mb-1.5">دورية الزيارات</label>
                    <select id="q-frequency" name="frequency" data-corp-sync="frequency" class="{{ $input }}">
                        <option value="">لسه مش محدد</option>
                        @foreach ($freqs as $i => $f)
                            <option value="{{ $i }}" @selected((string) old('frequency') === (string) $i)>{{ $f['label'] }} — {{ $f['visits'] }} {{ $f['visits'] > 10 ? 'زيارة' : 'زيارات' }} في السنة</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="sm:col-span-2">
                <label for="q-notes" class="block text-sm font-semibold mb-1.5">ملاحظات <span class="text-muted font-normal">(اختياري)</span></label>
                <textarea id="q-notes" name="notes" rows="3" class="{{ $input }}"
                          placeholder="عدد الفروع، مواعيد مناسبة للزيارات، أو أي تفاصيل تانية…">{{ old('notes') }}</textarea>
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="w-full py-4 rounded-full bg-brand hover:bg-brand-600 text-white font-extrabold text-lg transition-colors">
                    ابعت طلب عرض السعر
                </button>
                <p class="text-center text-xs text-muted mt-3">بتضغط إرسال معناه إنك موافق نتواصل معاك على الرقم ده.</p>
            </div>
        </form>
    </div>
</section>

{{-- ============ دورية الزيارات ============ --}}
@if ($freqs)
<section class="mx-auto max-w-5xl px-4 py-14">
    <h2 class="text-2xl md:text-3xl font-extrabold mb-6">اختار دورية الزيارات اللي تناسب نشاطك</h2>
    <div class="grid gap-4 {{ $mdCols[min(count($freqs), 3)] }}">
        @foreach ($freqs as $f)
            <div class="rounded-2xl border border-line p-6">
                <h3 class="text-xl font-extrabold">{{ $f['label'] }}</h3>
                <p class="text-brand font-bold mt-1">{{ $f['visits'] }} {{ $f['visits'] > 10 ? 'زيارة' : 'زيارات' }} في السنة</p>
                @if ($f['fit'] !== '')
                    <p class="text-muted mt-3 leading-relaxed">{{ $f['fit'] }}</p>
                @endif
            </div>
        @endforeach
    </div>
    @if ($slasAll)
        <p class="mt-6 text-muted leading-relaxed">
            ومع أي دورية بتختار وقت الاستجابة للأعطال:
            {{ collect($slasAll)->pluck('label')->implode('، أو ') }}.
        </p>
    @endif
</section>
@endif

{{-- ============ المميزات ============ --}}
@if ($features->isNotEmpty())
<section class="bg-surface">
    <div class="mx-auto max-w-5xl px-4 py-14">
        <h2 class="text-2xl md:text-3xl font-extrabold mb-8">إيه اللي بتاخده مع العقد</h2>
        <div class="grid gap-x-10 gap-y-8 md:grid-cols-2">
            @foreach ($features as $f)
                <div class="border-s-4 border-brand ps-5">
                    <h3 class="text-lg font-extrabold mb-1.5">{{ $f['title'] }}</h3>
                    <p class="text-muted leading-relaxed">{{ $f['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ القطاعات والتغطية ============ --}}
@if ($sectors->isNotEmpty() || filled(site('corp_coverage')))
<section class="mx-auto max-w-5xl px-4 py-14 grid gap-10 md:grid-cols-2">
    @if ($sectors->isNotEmpty())
        <div>
            <h2 class="text-2xl font-extrabold mb-5">بنخدم مين</h2>
            <ul class="space-y-3">
                @foreach ($sectors as $sector)
                    <li class="flex items-start gap-2.5">
                        <svg viewBox="0 0 24 24" class="w-5 h-5 mt-0.5 shrink-0 text-brand" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                        <span class="font-semibold">{{ $sector }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (filled(site('corp_coverage')))
        <div>
            <h2 class="text-2xl font-extrabold mb-5">بنشتغل فين</h2>
            <p class="text-lg leading-loose">{{ site('corp_coverage') }}</p>
            <a href="/areas" class="inline-block mt-4 font-bold text-brand hover:text-brand-600">كل مناطق الخدمة</a>
        </div>
    @endif
</section>
@endif

{{-- ============ خطوات التعاقد (تسلسل حقيقي => مرقّمة) ============ --}}
@if ($steps->isNotEmpty())
<section class="bg-surface">
    <div class="mx-auto max-w-5xl px-4 py-14">
        <h2 class="text-2xl md:text-3xl font-extrabold mb-8">إزاي نبدأ</h2>
        <ol class="grid gap-6 {{ $mdCols[min($steps->count(), 4)] }}">
            @foreach ($steps as $s)
                <li>
                    <span class="flex items-center justify-center w-10 h-10 rounded-full bg-navy text-white font-extrabold mb-3" aria-hidden="true">{{ $loop->iteration }}</span>
                    <h3 class="text-lg font-extrabold mb-1.5">{{ $s['title'] }}</h3>
                    <p class="text-muted leading-relaxed">{{ $s['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

{{-- ============ الأسئلة الشائعة ============ --}}
@if (! empty($faqs))
<section class="mx-auto max-w-3xl px-4 py-14">
    <h2 class="text-2xl md:text-3xl font-extrabold mb-6">أسئلة شائعة عن عقود الشركات</h2>
    <div class="space-y-3">
        @foreach ($faqs as $faq)
            <details class="group rounded-xl border border-line bg-white p-5">
                <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-lg">
                    {{ $faq['q'] }}
                    <svg class="faq-icon w-5 h-5 text-brand transition-transform shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <p class="text-muted leading-relaxed mt-3">{{ inline_md($faq['a']) }}</p>
            </details>
        @endforeach
    </div>
</section>
@endif

@endsection
