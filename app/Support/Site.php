<?php

namespace App\Support;

/**
 * مساعد صغير لقراءة بيانات الشركة من config/site.php مع تمييز الـ placeholders.
 * الهدف: الـ schema ميطبعش قيم وهمية (تليفون/إيميل placeholder).
 */
class Site
{
    /** رقم الاتصال الدولي لو حقيقي، وإلا null. */
    /** صفحة /warranty جاهزة للفهرسة؟ (نطاق الضمان + الاستثناءات متملّيين من الإعدادات) */
    public static function hasWarrantyPage(): bool
    {
        return filled(site('warranty_scope')) && filled(site('warranty_exclusions'));
    }

    public static function phoneTel(): ?string
    {
        $value = (string) site('phone_tel');

        return self::looksReal($value) ? $value : null;
    }

    /** رقم الاتصال الظاهر لو حقيقي، وإلا null (fallback لرقم الاتصال الدولي). */
    public static function phoneDisplay(): ?string
    {
        $value = trim((string) site('phone'));

        if (self::looksReal($value)) {
            return $value;
        }

        return self::phoneTel();
    }

    /** فيه رقم تليفون حقيقي نعرض زرار اتصال؟ (فاضي/placeholder => لأ). */
    public static function hasPhone(): bool
    {
        return self::phoneTel() !== null || self::phoneDisplay() !== null;
    }

    /** رقم الواتساب (دولي بدون +) لو حقيقي، وإلا null. */
    public static function whatsappNumber(): ?string
    {
        $value = trim((string) site('whatsapp'));
        if (! self::looksReal($value)) {
            return null;
        }

        // wa.me محتاج الصيغة الدولية من غير + ومن غير صفر محلي:
        // 01012345678 / 2001012345678 / +20 101... => 201012345678
        $digits = preg_replace('/\D+/', '', $value);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '200')) {
            $digits = '20' . substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '20' . substr($digits, 1);
        }

        return $digits !== '' ? $digits : null;
    }

    /** فيه رقم واتساب حقيقي نعرض زراره؟ */
    public static function hasWhatsapp(): bool
    {
        return self::whatsappNumber() !== null;
    }

    /** الإيميل لو متحدد، وإلا null. */
    public static function email(): ?string
    {
        $value = trim((string) site('email'));

        return $value !== '' ? $value : null;
    }

    /* ----------------------------------------------------------------
     | بيانات النشاط للـ structured data — كلها بترجع null/[] لو فاضية،
     | عشان الـ schema مايطبعش قيم وهمية.
     |----------------------------------------------------------------*/

    /** نطاق الأسعار (priceRange) لو متحدد. */
    public static function priceRange(): ?string
    {
        $value = trim((string) site('price_range'));

        return $value !== '' ? $value : null;
    }

    /** رابط مطلق للوجو لو متحدد. */
    public static function logoUrl(): ?string
    {
        return self::absoluteAsset((string) site('logo'));
    }

    /** رابط مطلق لصورة النشاط، و fallback على صورة المشاركة الافتراضية. */
    public static function businessImageUrl(): ?string
    {
        return self::absoluteAsset((string) site('business_image'))
            ?: self::absoluteAsset((string) site('default_og_image'));
    }

    /**
     * عنوان المقر كـ PostalAddress، أو null لو مفيش عنوان متسجّل
     * (نشاط بيخدم مناطق = Service-Area Business، مالوش عنوان في الـ schema).
     */
    public static function postalAddress(): ?array
    {
        $street   = trim((string) site('address_street'));
        $locality = trim((string) site('address_locality'));
        $region   = trim((string) site('address_region'));
        $postal   = trim((string) site('address_postal'));

        // العنوان مايتطبعش غير لو المدينة على الأقل متملّية.
        if ($locality === '') {
            return null;
        }

        return array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => $street ?: null,
            'addressLocality' => $locality,
            'addressRegion'   => $region ?: null,
            'postalCode'      => $postal ?: null,
            'addressCountry'  => 'EG',
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * مواعيد العمل كـ openingHoursSpecification، أو [] لو مش متسجّلة.
     * كل سطر لازم يكون فيه يوم واحد على الأقل + ساعة فتح + ساعة قفل.
     */
    public static function openingHoursSpec(): array
    {
        $rows = (array) site('opening_hours', []);
        $out  = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $days   = array_values(array_filter((array) ($row['days'] ?? [])));
            $opens  = trim((string) ($row['opens'] ?? ''));
            $closes = trim((string) ($row['closes'] ?? ''));

            if ($days === [] || $opens === '' || $closes === '') {
                continue;
            }

            $out[] = [
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => $days,
                'opens'     => $opens,
                'closes'    => $closes,
            ];
        }

        return $out;
    }

    /** الكاتب البشري المسؤول عن المحتوى التقني (Person)، أو null. */
    public static function author(): ?array
    {
        $name = trim((string) site('author_name'));

        if ($name === '') {
            return null;
        }

        $role = trim((string) site('author_role'));
        $url  = trim((string) site('author_url'));

        return array_filter([
            '@type'    => 'Person',
            'name'     => $name,
            'jobTitle' => $role ?: null,
            'url'      => $url ?: null,
            'worksFor' => ['@id' => rtrim(app(Seo::class)->baseUrl(), '/') . '/#business'],
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** الروابط الرسمية (sameAs) من إعدادات السوشيال. */
    public static function sameAs(): array
    {
        return array_values(array_filter(array_map(
            fn ($l) => is_array($l) ? trim((string) ($l['url'] ?? '')) : '',
            (array) site('social_links', [])
        )));
    }

    /** مسار داخل public أو رابط كامل => رابط مطلق، أو null لو فاضي. */
    protected static function absoluteAsset(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return rtrim(app(Seo::class)->baseUrl(), '/') . '/' . ltrim($value, '/');
    }

    /**
     * رقم placeholder بيبقى فيه سلسلة أصفار طويلة (مثال: 01000000000).
     * بنعتبره "حقيقي" طالما مفيش 7 أصفار متتالية أو أكتر.
     */
    protected static function looksReal(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value);

        if ($digits === null || $digits === '') {
            return false;
        }

        return ! preg_match('/0{7,}/', $digits);
    }
}
