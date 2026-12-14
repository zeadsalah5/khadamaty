@props(['variant' => 'dark'])

@php
    // dark = نص كحلي (للهيدر الأبيض) | light = نص أبيض (للفوتر/الهيرو)
    // auto = بياخد currentColor (للهيدر الشفّاف اللي بيقلب أبيض↔كحلي عند التمرير)
    $text = match ($variant) {
        'light' => '#ffffff',
        'auto'  => 'currentColor',
        default => 'var(--color-navy)',
    };
    $sub = match ($variant) {
        'light' => 'rgba(255,255,255,.75)',
        'auto'  => 'currentColor',
        default => 'var(--color-muted)',
    };
    $subOpacity = $variant === 'auto' ? '0.72' : '1';
@endphp

<a href="{{ url('/') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 group']) }}
   aria-label="{{ site('name') }} — الصفحة الرئيسية">
    {{-- الرمز: لوجو خدماتي (الترس والبيت والتكييف) --}}
    <img src="{{ asset('images/logo-mark.png') }}" width="44" height="44" alt="خدماتي للتكييفات"
         class="shrink-0 w-11 h-11 transition-transform duration-200 group-hover:-translate-y-0.5">

    {{-- الاسم كنص --}}
    <span class="leading-none">
        <span class="block text-lg font-extrabold tracking-tight" style="color: {{ $text }}">
            {{ site('logo_text') ?: site('name') }}
        </span>
        <span class="block text-[11px] font-medium mt-0.5" style="color: {{ $sub }}; opacity: {{ $subOpacity }}">
            {{ site('tagline') }}
        </span>
    </span>
</a>
