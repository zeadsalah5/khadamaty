@inject('seo', 'App\Support\Seo')
@props([
    'headline',
    'description' => null,
    'url' => null,
    'image' => null,
    'datePublished' => null,
    'dateModified' => null,
])
@php
    use App\Support\Site;

    $base = rtrim($seo->baseUrl(), '/');

    // الكاتب: شخص بإسم لو متسجّل في الإعدادات (إشارة E-E-A-T أقوى بكتير)،
    // وإلا بيرجع للشركة نفسها.
    $author = Site::author() ?: [
        '@type' => 'Organization',
        '@id'   => $base . '/#business',
        'name'  => site('name'),
    ];

    $data = [
        '@context'      => 'https://schema.org',
        '@type'         => 'BlogPosting',
        'headline'      => $headline,
        'description'   => $description,
        'url'           => $url,
        'mainEntityOfPage' => $url,
        'image'         => $image,
        'datePublished' => $datePublished,
        'dateModified'  => $dateModified ?: $datePublished,
        'inLanguage'    => 'ar-EG',
        'author'        => $author,
        'publisher'     => [
            '@type' => 'Organization',
            '@id'   => $base . '/#business',
            'name'  => site('name'),
        ],
    ];
@endphp
<x-schema.graph :data="$data" />
