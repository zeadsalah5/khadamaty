<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" sizes="192x192" href="{{ url('/icon-192.png').'?v=2' }}">
    <link rel="icon" href="{{ url('/favicon.ico').'?v=2' }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ url('/apple-touch-icon.png').'?v=2' }}">

    {{-- الميتا (title / canonical / robots=noindex,nofollow) --}}
    @include('layouts.partials.meta')

    {{-- نفس أكواد التتبع: تحويلات Google Ads للاتصال/الواتساب + GA4 + GTM --}}
    @include('layouts.partials.tracking-head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{--
    Layout صفحات الإعلانات: من غير قايمة ولا فوتر لينكات — كل الصفحة رايحة لزرار الاتصال.
    اتصال (شمال) + واتساب (يمين) ثابتين تحت، والرقم مكتوب على زرار الاتصال الأساسي.
--}}
<body class="min-h-screen flex flex-col bg-white">
    @php $gtmId = trim((string) site('gtm_id')); @endphp
    @if ($gtmId !== '')
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-navy text-white/60 text-center text-xs py-6 pb-28 md:pb-6">
        © {{ date('Y') }} {{ site('name') }}
    </footer>

    {{-- اتصال + واتساب ثابتين في الركنين --}}
    @if (\App\Support\Site::hasPhone())
        <a href="tel:{{ \App\Support\Site::phoneTel() }}" aria-label="اتصل بينا"
           class="fixed z-40 bottom-5 left-4 w-16 h-16 rounded-full bg-brand hover:bg-brand-600 text-white flex items-center justify-center shadow-xl shadow-brand/30 lp-pulse">
            <svg viewBox="0 0 24 24" class="w-8 h-8" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.2 2.5.57 3.6a1 1 0 0 1-.25 1l-2.2 2.2Z"/></svg>
        </a>
    @endif
    @if (\App\Support\Site::hasWhatsapp())
        <a href="https://wa.me/{{ \App\Support\Site::whatsappNumber() }}" target="_blank" rel="noopener" aria-label="تواصل معنا على واتساب"
           class="fixed z-40 bottom-5 right-4 w-16 h-16 rounded-full bg-accent hover:bg-accent-600 text-white flex items-center justify-center shadow-xl shadow-black/20">
            <svg viewBox="0 0 24 24" class="w-8 h-8" fill="currentColor" aria-hidden="true"><path d="M12 2a9.9 9.9 0 0 0-8.5 15l-1.3 4.8 4.9-1.3A10 10 0 1 0 12 2Zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.8-.6-3-1.3-5-4.4-5.1-4.6-.2-.2-1.3-1.7-1.3-3.2S6.5 7 6.8 6.7a1 1 0 0 1 .7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.4.5c-.2.2-.3.4-.1.7.2.3.9 1.4 1.9 2.3 1.3 1.1 2.3 1.5 2.6 1.6.3.1.5.1.6-.1l.7-.8c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.6.3.1.3.1.6-.1 1.3Z"/></svg>
        </a>
    @endif
</body>
</html>
