@props(['transparent' => false])

@php
    // قائمة الهيدر من الداشبورد (جدول menu_items)، وإلا القايمة الافتراضية.
    $nav = \App\Support\Catalog::menu('header');
    if (empty($nav)) {
        $nav = [
            ['label' => 'الخدمات', 'url' => route('services.index')],
            ['label' => 'المناطق', 'url' => route('areas.index')],
            ['label' => 'الماركات', 'url' => route('brands.index')],
            ['label' => 'المدونة', 'url' => route('blog.index')],
            ['label' => 'الأسعار', 'url' => route('prices')],
            ['label' => 'مين إحنا', 'url' => route('about')],
            ['label' => 'الأسئلة الشائعة', 'url' => route('faq')],
            ['label' => 'اتصل بينا', 'url' => route('contact')],
        ];
    }
    // رابط «المتجر» يظهر بس لو فيه منتج منشور؛ ومبيظهرش لو المتجر فاضي (حتى لو مضاف في القايمة).
    $hasShop = \App\Support\Store\Storefront::hasPublished();
    $isShopLink = fn ($url) => \Illuminate\Support\Str::contains($url, '/shop');
    $navHasShop = collect($nav)->contains(fn ($i) => $isShopLink($i['url'] ?? ''));

    if ($hasShop && ! $navHasShop) {
        // ندخّل «المتجر» بعد الماركات لو موجودة، وإلا في الآخر.
        $pos = collect($nav)->search(fn ($i) => \Illuminate\Support\Str::contains($i['url'] ?? '', '/brands'));
        $shopItem = ['label' => 'المتجر', 'url' => route('shop.index')];
        if ($pos !== false) {
            array_splice($nav, $pos + 1, 0, [$shopItem]);
        } else {
            $nav[] = $shopItem;
        }
    } elseif (! $hasShop && $navHasShop) {
        $nav = array_values(array_filter($nav, fn ($i) => ! $isShopLink($i['url'] ?? '')));
    }

    // رابط «أعمالنا» يظهر بس لو فيه عمل منشور في المعرض (زي المتجر).
    $hasPortfolio = \App\Models\Project::query()->published()->exists();
    $isPortfolioLink = fn ($url) => \Illuminate\Support\Str::contains($url, '/portfolio');
    $navHasPortfolio = collect($nav)->contains(fn ($i) => $isPortfolioLink($i['url'] ?? ''));

    if ($hasPortfolio && ! $navHasPortfolio) {
        // ندخّل «أعمالنا» بعد المدونة لو موجودة، وإلا في الآخر.
        $pos = collect($nav)->search(fn ($i) => \Illuminate\Support\Str::contains($i['url'] ?? '', '/blog'));
        $portfolioItem = ['label' => 'أعمالنا', 'url' => route('portfolio.index')];
        if ($pos !== false) {
            array_splice($nav, $pos + 1, 0, [$portfolioItem]);
        } else {
            $nav[] = $portfolioItem;
        }
    } elseif (! $hasPortfolio && $navHasPortfolio) {
        $nav = array_values(array_filter($nav, fn ($i) => ! $isPortfolioLink($i['url'] ?? '')));
    }

    // الروابط النسبية (/services) تتحوّل لمطلقة؛ الروابط الكاملة والأنكور تفضل زيّها.
    $nav = array_map(function ($i) {
        $i['url'] = \Illuminate\Support\Str::startsWith($i['url'], ['http://', 'https://', '#', 'mailto:', 'tel:', '//'])
            ? $i['url'] : url($i['url']);
        return $i;
    }, $nav);
    $bookUrl = url('/') . '#booking';

    // عداد السلة (من الـ session) — يظهر بس لو المتجر فيه منتجات منشورة.
    $cartCount = $hasShop ? \App\Support\Store\Cart::count() : 0;

    // حساب العميل والمفضلة (المرحلة 6D) — يظهروا بس لو فيه متجر.
    $customer = auth('customer')->user();
    $wishlistCount = $hasShop ? \App\Support\Store\Wishlist::count() : 0;
    $accountUrl = $customer ? route('account.orders') : route('login');
    $accountLabel = $customer ? 'حسابي وطلباتي' : 'تسجيل الدخول';
@endphp

<header @class([
        'sticky top-0 z-50 site-header',
        'bg-white/95 backdrop-blur border-b border-line' => ! $transparent,
        'site-header--transparent border-b' => $transparent,
    ])
    @if ($transparent) data-transparent-header @endif>
    <nav class="mx-auto max-w-6xl px-4 h-16 flex items-center justify-between gap-4" aria-label="التنقل الرئيسي">
        <x-logo :variant="$transparent ? 'auto' : 'dark'" />

        {{-- مجموعة ديسكتوب: روابط القايمة + الأزرار متجمّعة بنفس المحاذاة --}}
        <div class="hidden lg:flex items-center gap-3 xl:gap-6 whitespace-nowrap">
        {{-- روابط القايمة --}}
        <ul class="hdr-links flex items-center gap-3 xl:gap-5 text-sm font-semibold text-ink whitespace-nowrap">
            @foreach ($nav as $item)
                @php $isCurrent = rtrim(url()->current(), '/') === rtrim($item['url'], '/'); @endphp
                <li><a href="{{ $item['url'] }}" @if ($isCurrent) aria-current="page" @endif
                       class="hdr-link hover:text-brand transition-colors">{{ $item['label'] }}</a></li>
            @endforeach
        </ul>

        {{-- أزرار — ديسكتوب --}}
        <div class="flex items-center gap-2 xl:gap-3">
            {{-- البحث: لينك لـ /search، والـ JS بيفتح نافذة البحث بداله --}}
            <a href="{{ route('search') }}" data-search-open aria-label="{{ site('search_label') }}"
               class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full hdr-ghost border border-line text-ink transition-colors hover:border-brand hover:text-brand">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            </a>
            @if ($hasShop)
                {{-- المفضلة --}}
                <a href="{{ route('wishlist.show') }}" aria-label="المفضلة{{ $wishlistCount ? ' (' . $wishlistCount . ')' : '' }}"
                   class="relative inline-flex h-10 w-10 items-center justify-center rounded-full hdr-ghost border border-line text-ink transition-colors hover:border-brand hover:text-brand">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
                    @if ($wishlistCount)
                        <span class="absolute -top-1.5 -end-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-xs font-bold text-white">{{ $wishlistCount }}</span>
                    @endif
                </a>
                {{-- حساب العميل --}}
                <a href="{{ $accountUrl }}" aria-label="{{ $accountLabel }}"
                   class="inline-flex h-10 w-10 items-center justify-center rounded-full hdr-ghost border border-line text-ink transition-colors hover:border-brand hover:text-brand">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                </a>
                <a href="{{ route('cart.show') }}" aria-label="سلة المشتريات{{ $cartCount ? ' (' . $cartCount . ' منتج)' : '' }}"
                   class="relative inline-flex h-10 w-10 items-center justify-center rounded-full hdr-ghost border border-line text-ink transition-colors hover:border-brand hover:text-brand">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                    @if ($cartCount)
                        <span class="absolute -top-1.5 -end-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-xs font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            @endif
            @if (\App\Support\Site::hasPhone())
            <a href="tel:{{ \App\Support\Site::phoneTel() ?? \App\Support\Site::phoneDisplay() }}"
               aria-label="اتصل بينا" class="inline-flex min-h-10 items-center gap-2 px-3 xl:px-4 py-2 rounded-full hdr-ghost border border-line text-ink font-semibold text-sm hover:border-brand hover:text-brand transition-colors">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.5 15.5 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.3.2 2.5.57 3.6a1 1 0 0 1-.25 1l-2.2 2.2Z"/></svg>
                <span class="hidden xl:inline">اتصل بينا</span>
            </a>
            @endif
            <a href="{{ $bookUrl }}"
               class="inline-flex items-center px-5 py-2 rounded-full bg-brand hover:bg-brand-600 text-white font-bold text-sm transition-colors">
                احجز
            </a>
        </div>
        </div>{{-- /مجموعة ديسكتوب --}}

        {{-- أيقونات السلة/المفضلة + زر القايمة — موبايل --}}
        <div class="flex items-center gap-2 lg:hidden">
            {{-- البحث: لينك لـ /search، والـ JS بيفتح نافذة البحث بداله --}}
            <a href="{{ route('search') }}" data-search-open aria-label="{{ site('search_label') }}"
               class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg hdr-ghost border border-line text-ink transition-colors hover:border-brand hover:text-brand">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            </a>
            @if ($hasShop)
                <a href="{{ route('wishlist.show') }}" aria-label="المفضلة{{ $wishlistCount ? ' (' . $wishlistCount . ')' : '' }}"
                   class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg hdr-ghost border border-line text-ink">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
                    @if ($wishlistCount)
                        <span class="absolute -top-1.5 -end-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-xs font-bold text-white">{{ $wishlistCount }}</span>
                    @endif
                </a>
                <a href="{{ route('cart.show') }}" aria-label="سلة المشتريات{{ $cartCount ? ' (' . $cartCount . ' منتج)' : '' }}"
                   class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg hdr-ghost border border-line text-ink">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                    @if ($cartCount)
                        <span class="absolute -top-1.5 -end-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-xs font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            @endif

            {{-- زر قايمة الموبايل --}}
            <button type="button" id="menu-toggle"
                    class="inline-flex items-center justify-center w-10 h-10 rounded-lg hdr-ghost border border-line text-ink"
                    aria-label="فتح القائمة" aria-expanded="false" aria-controls="mobile-menu">
                <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </nav>

    {{-- قايمة الموبايل --}}
    <div id="mobile-menu" class="lg:hidden hidden border-t border-line bg-white">
        <ul class="px-4 py-3 space-y-1 text-sm font-semibold">
            @foreach ($nav as $item)
                <li><a href="{{ $item['url'] }}" class="block py-2.5 text-ink hover:text-brand" data-close-menu>{{ $item['label'] }}</a></li>
            @endforeach
            @if ($hasShop)
                <li class="border-t border-line pt-2 mt-1">
                    <a href="{{ $accountUrl }}" data-close-menu class="flex items-center gap-2 py-2.5 text-ink hover:text-brand">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                        {{ $accountLabel }}
                    </a>
                </li>
                @if ($customer)
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full py-2.5 text-start text-muted hover:text-brand">تسجيل الخروج</button>
                        </form>
                    </li>
                @endif
            @endif
            <li class="pt-2">
                <a href="{{ call_href($bookUrl) }}" data-close-menu
                   class="block text-center py-2.5 rounded-full bg-brand text-white font-bold">{{ call_label() }}</a>
            </li>
        </ul>
    </div>
</header>
