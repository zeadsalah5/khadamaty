@inject('seo', 'App\Support\Seo')
@php
    $base = rtrim($seo->baseUrl(), '/');
    $data = [
        '@context' => 'https://schema.org',
        '@type'    => 'WebSite',
        '@id'      => $base . '/#website',
        'name'     => 'شركة خدماتي للتكييفات',
        'alternateName' => 'Khadamaty AC',
        'url'      => $base . '/',
        'inLanguage' => 'ar-EG',
        // الموقع تبع نفس كيان الشركة (نفس الـ @id في organization/local-business).
        'publisher' => ['@id' => $base . '/#business'],
    ];
    // ملاحظة: مفيش SearchAction لأن البحث لسه مش متبني (هيتضاف مع صفحة الـ shop).
@endphp
<x-schema.graph :data="$data" />
