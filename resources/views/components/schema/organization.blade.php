@inject('seo', 'App\Support\Seo')
@php
    use App\Support\Site;

    $base = rtrim($seo->baseUrl(), '/');

    // نفس الـ @id بتاع HVACBusiness عن قصد: ده نفس الكيان، فمحركات البحث
    // بتدمج البلوكين في عقدة واحدة بدل ما تشوف شركتين منفصلتين.
    $data = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Organization',
        '@id'         => $base . '/#business',
        'name'        => site('name'),
        'url'         => $base . '/',
        'description' => trim((string) site('tagline')),
        'logo'        => Site::logoUrl(),
        'sameAs'      => Site::sameAs(),
    ];
@endphp
<x-schema.graph :data="$data" />
