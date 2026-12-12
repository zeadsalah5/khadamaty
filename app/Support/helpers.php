<?php

use App\Support\Settings;

if (! function_exists('site')) {
    /**
     * قراءة إعداد من لوحة التحكم (جدول settings) مع fallback تلقائي لـ config/site.php.
     * مثال: site('phone') أو site('announcement_enabled', false)
     */
    function site(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('public_note')) {
    /**
     * ملاحظة اختيارية (سعر/مدة/زمن وصول/توصيل) جاهزة للعرض على الزائر.
     * الحقول دي مسموح يفضل فيها «TODO» كتذكير لصاحب الموقع من غير ما يمنع النشر،
     * فلازم تتفلتر عند العرض: فاضية أو فيها TODO => null (القسم كله بيتخفى).
     */
    function public_note(?string $value): ?string
    {
        $value = trim((string) $value);

        return ($value === '' || stripos($value, 'TODO') !== false) ? null : $value;
    }
}

if (! function_exists('price_from_note')) {
    /**
     * أول سعر رقمي مكتوب في ملاحظة السعر (رقم متبوع بـ «ج.م» أو «جنيه») — للـ schema بس.
     * الملاحظة نص حر من الداشبورد؛ لو مفيهاش رقم واضح بترجع null (مفيش offers).
     * مبيألّفش سعر: الرقم لازم يكون ظاهر للزائر في نفس النص.
     */
    function price_from_note(?string $note): ?float
    {
        $note = public_note($note);

        if ($note === null) {
            return null;
        }

        // أرقام عربية/هندية => لاتينية
        $note = strtr($note, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        if (! preg_match('/(\d[\d,]*(?:\.\d+)?)\s*(?:ج\.?\s?م|جنيه)/u', $note, $m)) {
            return null;
        }

        $price = (float) str_replace(',', '', $m[1]);

        return $price > 0 ? $price : null;
    }
}

if (! function_exists('can_preview_drafts')) {
    /**
     * هل المستخدم الحالي مسموح له يشوف المسوّدات (الصفحات غير المنشورة)؟
     * الأدمن والمحرّر فقط — عشان يراجعوا المحتوى قبل النشر. الزائر العادي => 404.
     */
    function can_preview_drafts(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return (method_exists($user, 'isAdmin') && $user->isAdmin())
            || (method_exists($user, 'isEditor') && $user->isEditor());
    }
}

if (! function_exists('call_tel')) {
    /** رقم الاتصال من الإعدادات (لزرار «اتصل الآن»)، أو null لو مش متسجّل. */
    function call_tel(): ?string
    {
        $tel = \App\Support\Site::phoneTel() ?? \App\Support\Site::phoneDisplay();

        return filled($tel) ? $tel : null;
    }
}

if (! function_exists('call_href')) {
    /** رابط زرار «اتصل الآن»؛ لو مفيش رقم بيرجع لرابط الحجز. */
    function call_href(string $fallback): string
    {
        return ($tel = call_tel()) ? 'tel:' . $tel : $fallback;
    }
}

if (! function_exists('call_label')) {
    function call_label(): string
    {
        return call_tel() ? 'اتصل الآن' : 'احجز فني دلوقتي';
    }
}

if (! function_exists('inline_md')) {
    /**
     * نص قصير من الداشبورد (إجابة سؤال، عطل، نصيحة، عَرَض) بـ Markdown آمن سطر واحد:
     * **عريض** و[لينك](/blog/...) بيتعرضوا صح بدل ما يظهروا أقواس.
     * - HTML خام بيتشال، ولينكات javascript:/data: ممنوعة.
     * - اللينكات الداخلية بس (/... أو دومين الموقع)؛ أي لينك خارجي بيتحوّل لنص عادي.
     * - سطر جديد واحد => <br>.
     */
    function inline_md(?string $text): \Illuminate\Support\HtmlString
    {
        $text = trim((string) $text);
        if ($text === '') {
            return new \Illuminate\Support\HtmlString('');
        }

        $html = \Illuminate\Support\Str::inlineMarkdown($text, [
            'html_input'         => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $hosts = array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            'khadamaty-ac.com',
            'www.khadamaty-ac.com',
        ]);

        $html = preg_replace_callback('#<a href="([^"]*)"[^>]*>(.*?)</a>#su', function ($m) use ($hosts) {
            $href = html_entity_decode($m[1]);
            $host = parse_url($href, PHP_URL_HOST);
            $internal = str_starts_with($href, '/') && ! str_starts_with($href, '//')
                || ($host && in_array(strtolower($host), $hosts, true));

            return $internal
                ? '<a href="' . e($href) . '" class="text-brand font-semibold underline underline-offset-4 hover:text-brand-600">' . $m[2] . '</a>'
                : $m[2];
        }, $html);

        return new \Illuminate\Support\HtmlString(nl2br(trim($html), false));
    }
}

if (! function_exists('md_plain')) {
    /** نفس النص من غير Markdown (للـ schema والملخصات اللي جوه لينك): [نص](رابط) => نص، **x** => x. */
    function md_plain(?string $text): string
    {
        $text = (string) $text;
        $text = preg_replace('/!?\[([^\]]*)\]\([^)]*\)/u', '$1', $text);
        $text = preg_replace('/(\*\*|__)(.+?)\1/u', '$2', $text);

        return trim($text);
    }
}
