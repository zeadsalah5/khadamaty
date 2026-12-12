@extends('layouts.app')

{{--
    صفحة آراء العملاء.
    - بتعرض التقييمات المعتمدة بس (approved) من جدول reviews.
    - فاضي => "لسه مفيش تقييمات" + الصفحة noindex (من الـ Controller).
    - schema التقييمات بيطلع بس لو فيه تقييمات حقيقية معتمدة.
    - فورم «اكتب تقييمك» (#write): أي حد يكتب، والتقييم بيتحفظ pending لحد الاعتماد من الداشبورد.
    متغيرات: $reviews, $breadcrumbs
--}}

{{-- مفيش schema تقييمات (AggregateRating/Review) للشركة على موقعها: تقييمات «ذاتية» جوجل مابيعرضهاش
     وممكن يعتبرها structured data مخالفة. التقييمات بتتعرض للزائر بس. --}}

@section('content')
    <x-page-hero
        title="آراء العملاء"
        subtitle="تقييمات حقيقية من ناس جرّبت خدماتنا. كل تقييم بيتراجع قبل ما يتنشر."
        :breadcrumbs="$breadcrumbs" />

    <section class="mx-auto max-w-6xl px-4 pb-16 md:pb-20">
        @if ($reviews->isNotEmpty())
            @php
                $avg = round($reviews->avg('rating'), 1);
            @endphp

            {{-- ملخّص التقييم + لينك للفورم --}}
            <div class="flex flex-wrap items-center gap-4 mb-8">
                <div class="flex items-center gap-1 text-brand" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <svg viewBox="0 0 24 24" class="w-6 h-6" fill="{{ $i <= round($avg) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                    @endfor
                </div>
                <p class="font-bold text-lg">{{ $avg }} من 5
                    <span class="text-muted font-normal">— {{ $reviews->count() }} تقييم</span>
                </p>
                <a href="#write" class="ms-auto inline-flex items-center px-5 py-2.5 rounded-full border border-line hover:border-brand hover:text-brand font-bold transition-colors">اكتب تقييمك</a>
            </div>

            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($reviews as $review)
                    <li class="rounded-2xl border border-line bg-white p-6">
                        <div class="flex items-center gap-1 text-brand mb-3" role="img"
                             aria-label="{{ $review->rating }} من 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <svg viewBox="0 0 24 24" class="w-[18px] h-[18px]" fill="{{ $i <= $review->rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                            @endfor
                        </div>
                        <p class="text-ink/90 leading-relaxed mb-4 break-words">{{ $review->body }}</p>
                        <div class="text-sm">
                            <span class="font-bold break-words">{{ $review->name }}</span>
                            @if ($review->area || $review->service)
                                <span class="text-muted">
                                    — {{ collect([$review->area, $review->service])->filter()->implode(' · ') }}
                                </span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            {{-- حالة فاضية — من غير أي تقييمات مفبركة --}}
            <div class="rounded-2xl border border-dashed border-line bg-surface text-center py-16 px-4 max-w-2xl mx-auto">
                <div class="w-14 h-14 rounded-2xl bg-white border border-line flex items-center justify-center mx-auto mb-5 text-brand">
                    <svg viewBox="0 0 24 24" class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                </div>
                <h2 class="text-xl md:text-2xl font-extrabold mb-2">لسه مفيش تقييمات منشورة</h2>
                <p class="text-muted leading-relaxed">
                    هنعرض هنا آراء عملائنا الحقيقية بعد ما نراجعها. جرّبت خدمتنا؟ اكتب أول تقييم تحت.
                </p>
            </div>
        @endif
    </section>

    {{-- ============ اكتب تقييمك ============ --}}
    <section id="write" class="mx-auto max-w-2xl px-4 pb-16 md:pb-20 scroll-mt-24">
        <div class="text-center mb-6">
            <h2 class="text-2xl md:text-3xl font-extrabold mb-2">اكتب تقييمك</h2>
            <p class="text-muted leading-relaxed">جرّبت خدمتنا؟ قولنا رأيك بصراحة. التقييم بيظهر هنا بعد ما نراجعه.</p>
        </div>

        @if (session('review_success'))
            <div class="mb-6 rounded-xl bg-accent/10 border border-accent/30 text-accent-600 px-5 py-4 text-center font-semibold" role="status">
                {{ session('review_success') }}
            </div>
        @endif

        @php $rErrors = $errors->getBag('review'); @endphp
        @if ($rErrors->any())
            <div class="mb-6 rounded-xl bg-brand/10 border border-brand/30 text-brand px-5 py-4 font-semibold" role="alert">
                <p>التقييم ماتبعتش — صلّح دول وابعته تاني:</p>
                <ul class="mt-2 list-disc ps-5 text-sm font-normal">
                    @foreach ($rErrors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('reviews.store') }}" novalidate data-submit-once
              class="rounded-3xl border border-line bg-white p-6 md:p-8 grid gap-5 sm:grid-cols-2">
            @csrf

            {{-- فخ السبام (مخفي عن المستخدم) --}}
            <div class="hidden" aria-hidden="true">
                <label>لو إنت إنسان سيب الخانة دي فاضية
                    <input type="text" name="website" tabindex="-1" autocomplete="off" value="">
                </label>
            </div>

            {{-- النجوم: الـ radios مترتبة 5←1 في الـ DOM (row-reverse) عشان الـ hover/الاختيار يلوّن النجمة واللي قبلها --}}
            <fieldset class="sm:col-span-2 text-center" @if ($rErrors->has('rating')) aria-describedby="rating-error" @endif>
                <legend class="block w-full font-semibold mb-2">تقييمك للخدمة <span class="text-brand">*</span></legend>
                <div class="star-input" data-star-input>
                    @for ($i = 5; $i >= 1; $i--)
                        <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i) required
                               @if ($rErrors->has('rating') && $i === 1) aria-invalid="true" @endif>
                        <label for="rating-{{ $i }}" title="{{ $i }} من 5">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 17.8 6.8 19.2l1-5.8L3.5 9.2l5.9-.9L12 3Z"/></svg>
                            <span class="sr-only">{{ $i }} من 5</span>
                        </label>
                    @endfor
                </div>
                @if ($rErrors->has('rating')) <p id="rating-error" class="text-brand text-sm mt-1.5">{{ $rErrors->first('rating') }}</p> @endif
            </fieldset>

            <div class="sm:col-span-2">
                <label for="review-body" class="block text-sm font-semibold mb-1.5">رأيك في الخدمة <span class="text-brand">*</span></label>
                <textarea id="review-body" name="body" rows="4" required maxlength="1000" autocomplete="off"
                          @if ($rErrors->has('body')) aria-invalid="true" aria-describedby="review-body-error" @endif
                          class="w-full rounded-xl border border-line px-4 py-3 focus:border-brand focus:ring-0 {{ $rErrors->has('body') ? 'border-brand' : '' }}"
                          placeholder="الفني وصل إمتى، اشتغل إزاي، والتكييف بقى عامل إيه بعدها…">{{ old('body') }}</textarea>
                @if ($rErrors->has('body')) <p id="review-body-error" class="text-brand text-sm mt-1.5">{{ $rErrors->first('body') }}</p> @endif
            </div>

            <div>
                <label for="review-name" class="block text-sm font-semibold mb-1.5">الاسم <span class="text-brand">*</span></label>
                <input type="text" id="review-name" name="name" value="{{ old('name') }}" required maxlength="60"
                       autocomplete="name"
                       @if ($rErrors->has('name')) aria-invalid="true" aria-describedby="review-name-error" @endif
                       class="w-full rounded-xl border border-line px-4 py-3 focus:border-brand focus:ring-0 {{ $rErrors->has('name') ? 'border-brand' : '' }}"
                       placeholder="الاسم اللي يظهر مع التقييم…">
                @if ($rErrors->has('name')) <p id="review-name-error" class="text-brand text-sm mt-1.5">{{ $rErrors->first('name') }}</p> @endif
            </div>

            <div>
                <label for="review-phone" class="block text-sm font-semibold mb-1.5">رقم الموبايل (اختياري)</label>
                <input type="tel" id="review-phone" name="phone" value="{{ old('phone') }}" inputmode="numeric"
                       autocomplete="tel"
                       aria-describedby="review-phone-hint{{ $rErrors->has('phone') ? ' review-phone-error' : '' }}"
                       @if ($rErrors->has('phone')) aria-invalid="true" @endif
                       class="w-full rounded-xl border border-line px-4 py-3 focus:border-brand focus:ring-0 {{ $rErrors->has('phone') ? 'border-brand' : '' }}"
                       placeholder="01xxxxxxxxx…">
                <p id="review-phone-hint" class="text-muted text-xs mt-1.5">مابيظهرش على الموقع. بنستخدمه بس عشان نتأكد إنك عميلنا.</p>
                @if ($rErrors->has('phone')) <p id="review-phone-error" class="text-brand text-sm mt-1">{{ $rErrors->first('phone') }}</p> @endif
            </div>

            <div>
                <label for="review-service" class="block text-sm font-semibold mb-1.5">الخدمة (اختياري)</label>
                <select id="review-service" name="service"
                        class="w-full rounded-xl border border-line px-4 py-3 bg-white focus:border-brand focus:ring-0">
                    <option value="">اختر الخدمة</option>
                    @foreach ((array) site('booking_services') as $s)
                        <option value="{{ $s }}" @selected(old('service') === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="review-area" class="block text-sm font-semibold mb-1.5">المنطقة (اختياري)</label>
                <select id="review-area" name="area"
                        class="w-full rounded-xl border border-line px-4 py-3 bg-white focus:border-brand focus:ring-0">
                    <option value="">اختر المنطقة</option>
                    @foreach ((array) site('areas') as $a)
                        <option value="{{ $a }}" @selected(old('area') === $a)>{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <button type="submit" data-loading-text="بيتبعت…"
                        class="w-full py-4 rounded-full bg-brand hover:bg-brand-600 disabled:opacity-70 disabled:cursor-wait text-white font-extrabold text-lg transition-colors">
                    ابعت تقييمك
                </button>
            </div>
        </form>
    </section>
@endsection
