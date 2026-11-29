@inject('seo', 'App\Support\Seo')
@php
    use App\Support\Site;

    $base = rtrim($seo->baseUrl(), '/');

    // المناطق المنشورة فعلاً (اسم كل منطقة) — ولو مفيش، الوصف العام من الإعدادات.
    $areaNames = \App\Support\ContentCache::remember('schema.area_names', fn () => \App\Models\Area::query()
        ->where('is_published', true)->orderBy('name_ar')->pluck('name_ar')->all());
    $areaServed = $areaNames
        ? array_map(fn ($n) => ['@type' => 'City', 'name' => $n], $areaNames)
        : site('areas_label');

    // بنطبع بس الحقول اللي ليها قيمة حقيقية (مفيش telephone/address placeholder).
    $data = [
        '@context'    => 'https://schema.org',
        '@type'       => 'HVACBusiness',
        '@id'         => $base . '/#business',
        'name'        => site('name'),
        'description' => (function () {
            $tag = trim((string) site('tagline'));
            $lead = str_starts_with($tag, (string) site('name')) ? $tag : trim(site('name') . ' — ' . $tag, ' —');
            return $lead . ' في ' . site('areas_label') . '.';
        })(),
        'url'         => $base . '/',
        'areaServed'  => $areaServed,
        'telephone'   => Site::phoneTel(),          // null لو placeholder => بيتشال
        'email'       => Site::email(),              // null لو فاضي => بيتشال
        'sameAs'      => Site::sameAs(),             // فاضية => بتتشال
        'logo'        => Site::logoUrl(),            // من الإعدادات
        'image'       => Site::businessImageUrl(),   // صورة النشاط / صورة المشاركة
        'priceRange'  => Site::priceRange(),         // من الإعدادات
        'address'     => Site::postalAddress(),      // null = نشاط بيخدم مناطق (SAB)
        'openingHoursSpecification' => Site::openingHoursSpec(),
    ];

    // الكاتب/المحرّر المسؤول (لو متسجّل) بيبقى جزء من كيان الشركة.
    if ($author = Site::author()) {
        $data['employee'] = $author;
    }

    // مفيش AggregateRating لحد ما تكون فيه تقييمات حقيقية متجمّعة.
@endphp
<x-schema.graph :data="$data" />
