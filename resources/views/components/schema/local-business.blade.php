@inject('seo', 'App\Support\Seo')
@php
    use App\Support\Site;

    $base = rtrim($seo->baseUrl(), '/');

    // كيان الشركة (HVACBusiness + Organization). @id = /#business لأن كل الـ schema التانية بتشاور عليه.
    // كل قيمة هنا حقيقية من الإعدادات/الداتابيز — الحقل الفاضي بيتشال، ومفيش placeholders.

    // المناطق المنشورة فعلاً (اسم كل منطقة) — ولو مفيش، الوصف العام من الإعدادات.
    $areaNames = \App\Support\ContentCache::remember('schema.area_names', fn () => \App\Models\Area::query()
        ->where('is_published', true)->orderBy('name_ar')->pluck('name_ar')->all());
    $areaServed = $areaNames
        ? array_map(fn ($n) => ['@type' => 'Place', 'name' => $n], $areaNames)
        : site('areas_label');

    // الضمان من إعدادات الضمان (نفس نص /warranty) — بيدخل الوصف بس لو صفحة الضمان مكتملة.
    $warranty = Site::hasWarrantyPage() ? trim((string) site('warranty_scope')) : '';
    $description = 'شركة مصرية متخصصة في صيانة وإصلاح وتركيب وفك ونقل وغسيل وتنظيف التكييفات وشحن الفريون وتأسيس مواسير النحاس في '
        . site('areas_label') . ' والساحل الشمالي. زيارة في نفس اليوم، تحديد التكلفة قبل البدء، والدفع بعد الشغل وتجربة التبريد.'
        . ($warranty !== '' ? ' ' . rtrim($warranty, '.') . '.' : '');

    // knowsAbout: الماركات المنشورة فعلاً + مجالات الخبرة.
    $brandNames = \App\Models\Brand::query()->where('is_published', true)->orderBy('name_ar')->pluck('name_ar')->all();
    $knowsAbout = array_merge(
        array_map(fn ($n) => 'صيانة تكييفات ' . $n, $brandNames),
        ['أكواد أعطال التكييف', 'تأسيس مواسير النحاس للتكييف', 'شحن فريون R22 و R410A'],
    );

    // كتالوج العروض: من ملاحظة السعر الظاهرة في /prices (أقل رقم مكتوب + النص بالوحدة). من غير رقم => من غير سعر.
    $offers = \App\Models\Service::query()->where('is_published', true)
        ->whereIn('slug', ['ac-cleaning', 'ac-installation', 'ac-gas-refill', 'ac-piping-installation', 'ac-repair'])
        ->get()
        ->sortBy(fn ($s) => array_search($s->slug, ['ac-cleaning', 'ac-installation', 'ac-gas-refill', 'ac-piping-installation', 'ac-repair'], true))
        ->map(function ($s) use ($base) {
            $offer = [
                '@type' => 'Offer',
                'itemOffered' => ['@type' => 'Service', 'name' => $s->name_ar, 'url' => $base . '/services/' . $s->slug],
            ];
            if (($min = price_from_note($s->price_note)) !== null) {
                $offer['priceSpecification'] = [
                    '@type' => 'UnitPriceSpecification',
                    'minPrice' => $min == (int) $min ? (int) $min : $min,
                    'priceCurrency' => 'EGP',
                    'description' => \App\Support\LlmsTextFormatter::summary(public_note($s->price_note), 200),
                ];
            }

            return $offer;
        })->values()->all();

    $logo = Site::logoUrl();
    $hours = Site::openingHoursSpec();

    $data = [
        '@context'      => 'https://schema.org',
        '@type'         => ['HVACBusiness', 'Organization'],
        '@id'           => $base . '/#business',
        'name'          => 'شركة خدماتي للتكييفات',
        'alternateName' => ['خدماتي للتكييفات', 'شركة خدماتي لخدمات التكييف', 'شركة خدماتي للتكيف', 'Khadamaty AC'],
        'url'           => $base . '/',
        'logo'          => $logo ? [
            '@type' => 'ImageObject', '@id' => $base . '/#logo',
            'url' => $logo, 'contentUrl' => $logo, 'caption' => 'شعار شركة خدماتي للتكييفات',
        ] : null,
        'image'         => Site::businessImageUrl() ?: ($logo ? ['@id' => $base . '/#logo'] : null),
        'description'   => $description,
        'telephone'     => Site::phoneTel(),          // null لو placeholder => بيتشال
        'email'         => Site::email(),
        'priceRange'    => Site::priceRange(),
        'currenciesAccepted' => 'EGP',
        'address'       => Site::postalAddress() ?: ['@type' => 'PostalAddress', 'addressRegion' => 'القاهرة الكبرى', 'addressCountry' => 'EG'],
        'contactPoint'  => Site::phoneTel() ? [array_filter([
            '@type' => 'ContactPoint',
            'telephone' => Site::phoneTel(),
            'contactType' => 'customer service',
            'availableLanguage' => ['ar', 'en'],
            'areaServed' => 'EG',
            'hoursAvailable' => $hours ?: null,
        ])] : null,
        'openingHoursSpecification' => $hours,
        'areaServed'    => $areaServed,
        'knowsAbout'    => $knowsAbout,
        'hasOfferCatalog' => $offers ? [
            '@type' => 'OfferCatalog',
            'name' => 'خدمات وأسعار صيانة وتركيب التكييفات',
            'url' => $base . '/prices',
            'itemListElement' => $offers,
        ] : null,
        'sameAs'        => Site::sameAs(),             // من الإعدادات (السوشيال) — فاضية => بتتشال
    ];

    // الكاتب/المحرّر المسؤول (لو متسجّل) بيبقى جزء من كيان الشركة.
    if ($author = Site::author()) {
        $data['employee'] = $author;
    }

    // مفيش AggregateRating/Review: تقييمات الشركة على موقعها «ذاتية» وجوجل مابيقبلهاش.
@endphp
<x-schema.graph :data="$data" />
