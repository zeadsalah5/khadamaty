{{--
    أكواد التتبع — بتتحقن في <head> لو متحددة في لوحة التحكم (إعدادات الموقع).
    كلها اختيارية؛ فاضية => مفيش حاجة بتتطبع.
--}}
@php
    $ga4 = trim((string) site('ga4_id'));
    $gtm = trim((string) site('gtm_id'));
    $pixel = trim((string) site('meta_pixel_id'));
    // Google Ads: معرّف الوسم (AW-…) + label تحويل «ضغطة على رقم التليفون» (اختياري).
    $adsId = trim((string) site('google_ads_id'));
    $adsCallLabel = trim((string) site('google_ads_call_label'));
    $adsWaLabel = trim((string) site('google_ads_whatsapp_label'));
    if (! preg_match('/^AW-\d+$/', $adsId)) { $adsId = ''; }
    if (! preg_match('/^[A-Za-z0-9_-]+$/', $adsCallLabel)) { $adsCallLabel = ''; }
    if (! preg_match('/^[A-Za-z0-9_-]+$/', $adsWaLabel)) { $adsWaLabel = ''; }
    $customHead = (string) site('custom_head');
    $bingVerify = trim((string) site('bing_site_verification'));
    if (! preg_match('/^[A-Za-z0-9]+$/', $bingVerify)) { $bingVerify = ''; }
@endphp

@if ($bingVerify !== '')
<meta name="msvalidate.01" content="{{ $bingVerify }}">
@endif

@if ($gtm !== '' || $ga4 !== '' || $adsId !== '')
<script>
    // تحميل سكربتات التتبع/الإعلانات عند أول تفاعل (لمس/ضغط/كيبورد/سكرول) أو بعد 1.5 ثانية — أيهما أسبق —
    // عشان ماتنافسش أول رسم للصفحة. أي ضغطة (زي اتصال/واتساب) بتحمّل السكربت فوراً، والأحداث اللي
    // قبلها متسجّلة في dataLayer وبتتبعت أول ما يوصل، فمفيش تحويل بيستنى load كامل.
    (function () {
        var queue = [], started = false;
        var events = ['pointerdown', 'keydown', 'touchstart', 'scroll'];
        var start = function () {
            if (started) return;
            started = true;
            events.forEach(function (e) { window.removeEventListener(e, start, true); });
            queue.forEach(function (src) {
                var s = document.createElement('script'); s.async = true; s.src = src;
                document.head.appendChild(s);
            });
        };
        events.forEach(function (e) { window.addEventListener(e, start, { capture: true, passive: true, once: true }); });
        setTimeout(start, 1500);
        window.khLoadLater = function (src) {
            if (started) { var s = document.createElement('script'); s.async = true; s.src = src; document.head.appendChild(s); }
            else queue.push(src);
        };
    })();
</script>
@endif

@if ($gtm !== '')
<!-- Google Tag Manager -->
<script>(function(w,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});w.khLoadLater('https://www.googletagmanager.com/gtm.js?id='+i);})(window,'dataLayer','{{ $gtm }}');</script>
<!-- End Google Tag Manager -->
@endif

@if ($ga4 !== '' || $adsId !== '')
<script>
    window.khLoadLater('https://www.googletagmanager.com/gtag/js?id={{ $ga4 !== '' ? $ga4 : $adsId }}');
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    @if ($ga4 !== '') gtag('config', '{{ $ga4 }}'); @endif
    @if ($adsId !== '') gtag('config', '{{ $adsId }}'); @endif
</script>
@if ($adsId !== '')
<script>
    // ضغطة على أي رابط اتصال (tel:) => تحويل في Google Ads.
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href^="tel:"]');
        if (!a) return;
        @if ($adsCallLabel !== '')
        gtag('event', 'conversion', {send_to: '{{ $adsId }}/{{ $adsCallLabel }}'});
        @else
        gtag('event', 'phone_call_click', {send_to: '{{ $adsId }}'});
        @endif
    }, true);
    @if ($adsWaLabel !== '')
    // ضغطة على أي رابط واتساب => تحويل «WhatsApp Click».
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href*="wa.me"], a[href*="api.whatsapp.com"], a[href^="whatsapp:"]');
        if (!a) return;
        gtag('event', 'conversion', {send_to: '{{ $adsId }}/{{ $adsWaLabel }}'});
    }, true);
    @endif
</script>
@endif
@endif

@if ($pixel !== '')
<script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
    n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '{{ $pixel }}'); fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $pixel }}&ev=PageView&noscript=1"/></noscript>
@endif

@if (trim($customHead) !== '')
{{-- كود إضافي خام من لوحة التحكم (أدمن موثوق) --}}
{!! $customHead !!}
@endif
