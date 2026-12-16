@props(['src', 'alt'])

{{-- صورة غلاف تحت عنوان الصفحة: 16:9، lazy. بتستخدمها صفحات المناطق والصفحات الثابتة. --}}
<section class="mx-auto max-w-6xl px-4 pb-10 md:pb-12">
    <div class="overflow-hidden rounded-3xl border border-line bg-surface">
        <img src="{{ $src }}" alt="{{ $alt }}"
             width="1280" height="720" loading="lazy" decoding="async"
             class="w-full h-auto aspect-video object-cover">
    </div>
</section>
