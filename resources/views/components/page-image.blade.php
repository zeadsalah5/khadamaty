@props(['slug', 'alt'])

{{--
    صورة صفحة ثابتة من «صور الصفحات» في الداشبورد (إعدادات page_image_{slug} وpage_image_alt_{slug}).
    مفيش صورة = مفيش حاجة خالص. النص البديل فاضي = عنوان الصفحة (H1).
--}}
@php
    $file = site('page_image_' . $slug);
    $altText = trim((string) site('page_image_alt_' . $slug)) ?: $alt;
@endphp

@if (filled($file) && is_string($file))
    <x-cover-image :src="\Illuminate\Support\Facades\Storage::disk('pages')->url($file)" :alt="$altText" />
@endif
