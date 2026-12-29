@props(['service' => null, 'area' => null, 'brand' => null])
{{-- صندوق «خدمة قريبة» (تركيب ↔ فك وتركيب...) — الأزواج والنصوص من الإعدادات. بيتخفى لو مفيش زوج للخدمة دي. --}}
@php $cross = \App\Support\ServiceCrossLinks::for($service, $area, $brand); @endphp
@if ($cross)
    <aside {{ $attributes->merge(['class' => 'not-prose rounded-2xl border border-line bg-surface p-5 md:p-6 flex flex-col sm:flex-row sm:items-center gap-4 justify-between']) }} data-cross-link>
        <div class="min-w-0">
            @if ($cross['lead'] !== '')
                <p class="font-extrabold text-lg text-ink">{{ $cross['lead'] }}</p>
            @endif
            @if ($cross['sub'] !== '')
                <p class="text-muted text-sm mt-1 leading-relaxed">{{ $cross['sub'] }}</p>
            @endif
        </div>
        <a href="{{ $cross['url'] }}"
           class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full border-2 border-brand text-brand hover:bg-brand hover:text-white font-bold transition-colors">
            {{ $cross['text'] }}
            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
    </aside>
@endif
