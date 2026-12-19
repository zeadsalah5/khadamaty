<?php

namespace App\Models;

use App\Models\Concerns\HasReviewWorkflow;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Area extends Model
{
    use HasReviewWorkflow, Publishable;

    protected $fillable = [
        'slug', 'name_ar', 'h1', 'image', 'image_alt', 'is_featured', 'featured_order', 'excerpt', 'intro',
        'common_problems', 'neighborhoods', 'top_services', 'eta_note', 'faqs',
        'delivers', 'delivery_fee', 'delivery_note',
        'seo_title', 'seo_description',
        'is_published', 'published_at',
        'content_status', 'reviewed_by', 'reviewed_at',
        'similarity_ack_by', 'similarity_ack_at', 'similarity_pct',
    ];

    protected $casts = [
        'is_published'      => 'boolean',
        'is_featured'       => 'boolean',
        'published_at'      => 'datetime',
        'reviewed_at'       => 'datetime',
        'similarity_ack_at' => 'datetime',
        'common_problems'   => 'array',
        'neighborhoods'     => 'array',
        'top_services'      => 'array',
        'faqs'              => 'array',
        'delivers'          => 'boolean',
        'delivery_fee'      => 'decimal:2',
    ];

    /**
     * الحقول اللي بتتفحص للـ TODO وتدخل في حساب التشابه.
     * eta_note مستثنى (معلومة تشغيلية محلية اختيارية — TODO فيها تذكير مش مانع).
     */
    /** رابط صورة المنطقة (اختيارية) — null لو مفيش صورة مرفوعة. */
    public function imageUrl(): ?string
    {
        return filled($this->image) ? Storage::disk('areas')->url($this->image) : null;
    }

    public function reviewableTextFields(): array
    {
        return ['name_ar', 'excerpt', 'intro', 'common_problems', 'neighborhoods',
            'top_services', 'faqs', 'seo_title', 'seo_description'];
    }

    public function reviewTypeLabel(): string
    {
        return 'منطقة';
    }

    /** المنطقة داخل نطاق التوصيل؟ (بيتحكم في إتاحتها في الـ checkout). */
    public function isDeliverable(): bool
    {
        return (bool) $this->delivers;
    }

    /**
     * محتوى المنطقة كامل كفاية إنها تتنشر؟
     * لازم: مقدمة (intro) + مشاكل شائعة + أحياء + خدمات مطلوبة + أسئلة شائعة.
     * (زمن الوصول eta_note معلومة تشغيلية محلية = اختياري/TODO، مش شرط للنشر.)
     */
    public function hasCompleteContent(): bool
    {
        return empty($this->missingContent());
    }

    /** الحقول الناقصة اللازمة للنشر (كـ labels عربية) — تظهر في الداشبورد. */
    public function missingContent(): array
    {
        $required = [
            'intro' => 'المقدمة',
            'common_problems' => 'المشاكل الشائعة',
            'neighborhoods' => 'الأحياء',
            'top_services' => 'الخدمات الأكثر طلباً',
            'faqs' => 'الأسئلة الشائعة',
        ];

        return array_values(array_filter(
            array_map(fn ($field, $label) => filled($this->{$field}) ? null : $label, array_keys($required), $required)
        ));
    }

    /**
     * «أهم المناطق» للقوايم المختصرة (الرئيسية، مين إحنا، الفوتر): المنشورة المميّزة بترتيبها (8 بالكتير).
     * لو مفيش ولا منطقة متعلّمة مميّزة بترجع أول 8 منشورة بالاسم. بتتكاش وبتتمسح مع أي حفظ.
     *
     * @return array<int, array{name: string, slug: string}>
     */
    /**
     * رابط كل منطقة مميّزة في الفوتر: صفحة «صيانة التكييف في المنطقة» لو منشورة وكاملة
     * (نفس شرط السايت ماب)، وإلا صفحة المنطقة العامة. بتتكاش وبتتمسح مع أي حفظ.
     *
     * @return array<int, array{name: string, slug: string, url: string}>
     */
    public static function footerLinks(string $serviceSlug = 'ac-maintenance'): array
    {
        $paths = \App\Support\ContentCache::remember('footer.area_maintenance_paths', function () use ($serviceSlug) {
            $service = Service::query()->published()->where('slug', $serviceSlug)->first();
            if (! $service) {
                return [];
            }

            return AreaServicePage::query()->published()
                ->where('service_id', $service->id)
                ->with('area')
                ->get()
                ->filter(fn ($p) => $p->hasCompleteContent() && $p->area && $p->area->is_published)
                ->mapWithKeys(fn ($p) => [$p->area->slug => '/areas/' . $p->area->slug . '/' . $service->slug])
                ->all();
        });

        return array_map(fn ($a) => $a + ['url' => $paths[$a['slug']] ?? '/areas/' . $a['slug']], static::featuredList());
    }

    public static function featuredList(int $limit = 8): array
    {
        return \App\Support\ContentCache::remember("areas.featured", function () use ($limit) {
            $q = static::query()->published();
            $featured = (clone $q)->where("is_featured", true)
                ->orderByRaw("featured_order is null")->orderBy("featured_order")->orderBy("name_ar")
                ->take($limit)->get(["name_ar", "slug"]);
            $rows = $featured->isNotEmpty() ? $featured : (clone $q)->orderBy("name_ar")->take($limit)->get(["name_ar", "slug"]);

            return $rows->map(fn ($a) => ["name" => $a->name_ar, "slug" => $a->slug])->all();
        });
    }
}
