<?php

namespace App\Http\Controllers;

use App\Models\Appliance;
use App\Models\Area;
use App\Models\AreaServicePage;
use App\Models\Brand;
use App\Models\BrandServicePage;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Vendor;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * خريطة الأنواع: المفتاح = اسم الساب-سايت ماب، والقيمة = [الموديل, المسار].
     * بس العناصر المنشورة (published) بتدخل.
     */
    protected function types(): array
    {
        return [
            'services'   => [Service::class,   '/services'],
            'areas'      => [Area::class,      '/areas'],
            'brands'     => [Brand::class,     '/brands'],
            'blog'       => [Post::class,      '/blog'],
            'products'   => [Product::class,   '/shop'],
            'portfolio'  => [Project::class,   '/portfolio'],
        ];
    }

    protected function base(): string
    {
        return rtrim(app(Seo::class)->baseUrl(), '/');
    }

    // مدة كاش نتايج الاستعلامات (ثواني). SEO مش محتاج lastmod لحظي.
    protected int $ttl = 600;

    /**
     * كل روابط الصفحات اللي في السايت ماب (من غير الصور) — لـ IndexNow (khadamaty:indexnow-submit).
     *
     * @return array<int, string>
     */
    public function allUrls(): array
    {
        $xml = $this->buildPages() . $this->buildBrandServices() . $this->buildAreaServices();
        foreach (array_keys($this->types()) as $type) {
            $xml .= $this->buildType($type);
        }

        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);

        return array_values(array_unique(array_map(
            fn ($u) => html_entity_decode($u, ENT_QUOTES | ENT_XML1, 'UTF-8'),
            $m[1]
        )));
    }

    /** sitemap index — بيشاور بس على الساب-سايت مابس اللي فيها روابط فعلاً. */
    public function index(): Response
    {
        $xml = Cache::remember('sitemap:index:' . md5($this->base()), $this->ttl, fn () => $this->buildIndex());

        return $this->xml($xml);
    }

    protected function buildIndex(): string
    {
        $base = $this->base();
        $sitemaps = [];

        // صفحة pages: دايماً فيها الرئيسية على الأقل.
        $sitemaps[] = [
            'loc'     => $base . '/sitemap-pages.xml',
            'lastmod' => $this->pagesLastmod(),
        ];

        foreach ($this->types() as $name => [$model, $path]) {
            $query = $model::query()->published();
            if ($query->count() === 0) {
                continue; // مفيش منشور => مانعملش ساب-سايت ماب فاضي
            }
            $sitemaps[] = [
                'loc'     => $base . "/sitemap-{$name}.xml",
                // المدونة: آخر تعديل حقيقي في المحتوى (مش أي حفظ للمقال).
                'lastmod' => $this->iso($query->max(
                    $model === Post::class ? Post::contentTimestampColumn() : 'updated_at'
                )),
            ];
        }

        // صفحات (ماركة × خدمة): بتظهر بس لو فيه صفحة واحدة مكتملة ومنشورة على الأقل.
        $brandServices = $this->indexableBrandServices();
        if ($brandServices->isNotEmpty()) {
            $sitemaps[] = [
                'loc'     => $base . '/sitemap-brand-services.xml',
                'lastmod' => $this->iso($brandServices->max('updated_at')),
            ];
        }

        // صفحات (منطقة × خدمة): نفس المنطق.
        $areaServices = $this->indexableAreaServices();
        if ($areaServices->isNotEmpty()) {
            $sitemaps[] = [
                'loc'     => $base . '/sitemap-area-services.xml',
                'lastmod' => $this->iso($areaServices->max('updated_at')),
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($sitemaps as $s) {
            $xml .= '  <sitemap>' . "\n";
            $xml .= '    <loc>' . e($s['loc']) . '</loc>' . "\n";
            if ($s['lastmod']) {
                $xml .= '    <lastmod>' . $s['lastmod'] . '</lastmod>' . "\n";
            }
            $xml .= '  </sitemap>' . "\n";
        }
        $xml .= '</sitemapindex>' . "\n";

        return $xml;
    }

    /** الصفحات الثابتة + فهارس الأقسام اللي فيها محتوى منشور (indexable فقط). */
    public function pages(): Response
    {
        $xml = Cache::remember('sitemap:pages:' . md5($this->base()), $this->ttl, fn () => $this->buildPages());

        return $this->xml($xml);
    }

    protected function buildPages(): string
    {
        $base = $this->base();

        $urls = [[
            'loc'     => $base . '/',
            'lastmod' => $this->pagesLastmod(),
        ]];

        // الصفحات التعريفية/الوظيفية الثابتة (indexable). صفحات "قريباً"/الفاضية
        // (زي /reviews وهي فاضية) مش مدرجة هنا عمداً عشان تفضل noindex.
        foreach (['/about', '/prices', '/faq', '/contact', '/request-service', '/diagnose', '/ac-calculator', '/corporate-ac-contracts'] as $staticPath) {
            $urls[] = [
                'loc'     => $base . $staticPath,
                'lastmod' => $this->pagesLastmod(),
            ];
        }

        // /warranty — بتدخل بس لما محتوى الضمان يكون متكتب (نفس شرط الـ index في الصفحة).
        if (\App\Support\Site::hasWarrantyPage()) {
            $urls[] = ['loc' => $base . '/warranty', 'lastmod' => $this->pagesLastmod()];
        }

        // الصفحات من جدول الصفحات (/pages/{slug} زي الشروط والخصوصية): المنشورة بس.
        foreach (\App\Models\Page::query()->published()->orderBy('slug')->get() as $page) {
            $urls[] = [
                'loc'     => $base . '/pages/' . $page->getRouteKey(),
                'lastmod' => $this->iso($page->updated_at),
            ];
        }

        // /used — صفحة محتوى ثابتة قابلة للفهرسة (بتدخل لو فيه منتجات أصلاً في المتجر).
        if (Product::query()->published()->count() > 0) {
            $urls[] = [
                'loc'     => $base . '/used',
                'lastmod' => $this->pagesLastmod(),
            ];
        }

        // فهرس كل نوع بيدخل بس لو فيه عناصر منشورة (غير كده هو noindex).
        foreach ($this->types() as [$model, $path]) {
            $query = $model::query()->published();
            if ($query->count() === 0) {
                continue;
            }
            $urls[] = [
                'loc'     => $base . $path,
                'lastmod' => $this->iso($query->max('updated_at')),
            ];
        }

        // صفحات أقسام المتجر اللي فيها منتجات منشورة (محتوى فريد indexable).
        foreach ($this->publishedShopCategoryUrls($base) as $catUrl) {
            $urls[] = $catUrl;
        }

        return $this->urlsetXml($urls);
    }

    /** ساب-سايت ماب لنوع واحد: روابط العناصر المنشورة مع lastmod من updated_at. */
    public function type(string $type): Response
    {
        // صفحات (ماركة × خدمة): بنية URL مختلفة فمش ضمن types() العادية.
        if ($type === 'brand-services') {
            $xml = Cache::remember(
                'sitemap:type:brand-services:' . md5($this->base()),
                $this->ttl,
                fn () => $this->buildBrandServices()
            );

            return $this->xml($xml);
        }

        // صفحات (منطقة × خدمة).
        if ($type === 'area-services') {
            $xml = Cache::remember(
                'sitemap:type:area-services:' . md5($this->base()),
                $this->ttl,
                fn () => $this->buildAreaServices()
            );

            return $this->xml($xml);
        }

        abort_unless(isset($this->types()[$type]), 404);

        $xml = Cache::remember(
            "sitemap:type:{$type}:" . md5($this->base()),
            $this->ttl,
            fn () => $this->buildType($type)
        );

        return $this->xml($xml);
    }

    protected function buildType(string $type): string
    {
        [$model, $path] = $this->types()[$type];
        $base = $this->base();

        // المنتجات: المسار الكانوني /shop/{category}/{slug}، والمباع القديم (٦٠ يوم+) بيخرج.
        if ($type === 'products') {
            $urls = Product::query()->published()
                ->with('category')
                ->orderByDesc('updated_at')
                ->get()
                ->filter(fn (Product $p) => $p->isIndexable() && $p->category)
                ->map(fn (Product $p) => [
                    'loc'     => $base . $p->path(),
                    'lastmod' => $this->iso($p->updated_at),
                    'images'  => array_map(fn ($u) => $this->absImage($u), $p->imageUrls()),
                ])->values()->all();

            return $this->urlsetXml($urls);
        }

        $urls = $model::query()->published()
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn ($m) => [
                'loc'     => $base . $path . '/' . $m->getRouteKey(),
                // المقالات: lastmod من آخر تعديل حقيقي في المحتوى، مش من أي حفظ.
                'lastmod' => $this->iso($m instanceof Post ? $m->contentUpdatedAt() : $m->updated_at),
                'images'  => $this->imagesFor($m),
            ])->all();

        // المدونة: ضمّ صفحات التصنيفات اللي فيها مقالات منشورة (indexable).
        // التصنيف الفاضي بيبقى noindex فمابيدخلش السايت ماب.
        if ($type === 'blog') {
            foreach ($this->blogCategoryUrls($base) as $catUrl) {
                $urls[] = $catUrl;
            }
        }

        // مفيش منشور => urlset فاضي (الـ index مابيشاورش عليه أصلاً).
        return $this->urlsetXml($urls);
    }

    /** روابط صفحات تصنيفات المدونة اللي فيها مقالات منشورة. */
    protected function blogCategoryUrls(string $base): array
    {
        return \App\Models\PostCategory::query()
            ->whereHas('posts', fn ($q) => $q->where('is_published', true), '>=', 3) // نفس شرط index في صفحة التصنيف
            ->orderBy('sort')
            ->get()
            ->map(fn ($c) => [
                'loc'     => $base . '/blog/category/' . $c->getRouteKey(),
                'lastmod' => $this->iso($c->posts()->where('is_published', true)->max(Post::contentTimestampColumn())),
            ])->all();
    }

    /** روابط صفحات أقسام المتجر اللي فيها منتجات منشورة (indexable). */
    protected function publishedShopCategoryUrls(string $base): array
    {
        return \App\Models\ProductCategory::query()->published()
            ->orderBy('position')
            ->get()
            ->filter(fn ($c) => $c->publishedProductsQuery()->exists())
            ->map(fn ($c) => [
                'loc'     => $base . $c->path(),
                'lastmod' => $this->iso($c->publishedProductsQuery()->max('updated_at')),
            ])->values()->all();
    }

    /**
     * صفحات (ماركة × خدمة) القابلة للفهرسة: منشورة + محتواها كامل + الماركة والخدمة منشورتين.
     * (نفس منطق المنتجات: فلترة الـ indexable في PHP بعد تحميل العلاقات.)
     */
    protected function indexableBrandServices(): \Illuminate\Support\Collection
    {
        return BrandServicePage::query()->published()
            ->with(['brand', 'service'])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (BrandServicePage $p) => $p->hasCompleteContent()
                && $p->brand && $p->brand->is_published
                && $p->service && $p->service->is_published);
    }

    /** ساب-سايت ماب لصفحات (ماركة × خدمة) القابلة للفهرسة. */
    protected function buildBrandServices(): string
    {
        $base = $this->base();

        $urls = $this->indexableBrandServices()
            ->map(fn (BrandServicePage $p) => [
                'loc'     => $base . '/brands/' . $p->brand->slug . '/' . $p->service->slug,
                'lastmod' => $this->iso($p->updated_at),
            ])->values()->all();

        return $this->urlsetXml($urls);
    }

    /**
     * صفحات (منطقة × خدمة) القابلة للفهرسة: منشورة + مكتملة + المنطقة والخدمة منشورتين.
     */
    protected function indexableAreaServices(): \Illuminate\Support\Collection
    {
        return AreaServicePage::query()->published()
            ->with(['area', 'service'])
            ->orderByDesc('updated_at')
            ->get()
            ->filter(fn (AreaServicePage $p) => $p->hasCompleteContent()
                && $p->area && $p->area->is_published
                && $p->service && $p->service->is_published);
    }

    /** ساب-سايت ماب لصفحات (منطقة × خدمة) القابلة للفهرسة. */
    protected function buildAreaServices(): string
    {
        $base = $this->base();

        $urls = $this->indexableAreaServices()
            ->map(fn (AreaServicePage $p) => [
                'loc'     => $base . '/areas/' . $p->area->slug . '/' . $p->service->slug,
                'lastmod' => $this->iso($p->updated_at),
                'images'  => filled($p->image) ? [$base . '/images/area-services/' . $p->image] : [],
            ])->values()->all();

        return $this->urlsetXml($urls);
    }

    protected function pagesLastmod(): ?string
    {
        // أحدث تعديل في الخدمات/المناطق (المحتوى الأساسي المنشور) أو دلوقتي.
        $latest = collect([
            Service::query()->published()->max('updated_at'),
            Area::query()->published()->max('updated_at'),
        ])->filter()->max();

        return $this->iso($latest ?: now());
    }

    protected function urlsetXml(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . e($u['loc']) . '</loc>' . "\n";
            if (! empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . $u['lastmod'] . '</lastmod>' . "\n";
            }
            // Image sitemap: الصور الحقيقية المترفوعة للصفحة بس (من غير caption/title — جوجل لغاهم 2022).
            foreach (array_unique(array_filter($u['images'] ?? [])) as $img) {
                $xml .= '    <image:image><image:loc>' . e($img) . '</image:loc></image:image>' . "\n";
            }
            $xml .= '  </url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";

        return $xml;
    }

    /**
     * صور العنصر للـ Image sitemap (المترفوعة بس — مفيش صورة افتراضية):
     * الخدمة: صورتها، المقالة: الغلاف، المشروع: الغلاف + المعرض.
     */
    protected function imagesFor($m): array
    {
        return match (true) {
            $m instanceof Service => filled($m->image) ? [$this->absImage($m->imageUrl())] : [],
            $m instanceof Post    => filled($m->cover) ? [$this->base() . '/images/blog/' . $m->cover] : [],
            $m instanceof Project => array_merge(
                [$this->absImage($m->coverUrl())],
                array_map(fn ($u) => $this->absImage($u), $m->galleryUrls()),
            ),
            default => [],
        };
    }

    /** أي رابط صورة (نسبي أو بدومين تاني) => مطلق على الدومين الكانوني. */
    protected function absImage(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return $this->base() . '/' . ltrim(parse_url($url, PHP_URL_PATH) ?: $url, '/');
    }

    protected function iso($value): ?string
    {
        if (! $value) {
            return null;
        }

        return ($value instanceof Carbon ? $value : Carbon::parse($value))->toAtomString();
    }

    protected function xml(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
