<?php

namespace App\Models;

use App\Models\Concerns\HasReviewWorkflow;
use App\Models\Concerns\Publishable;
use App\Support\ArticleContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Post extends Model
{
    use HasReviewWorkflow, Publishable;

    protected $fillable = [
        'slug', 'title_ar', 'excerpt', 'body', 'cover', 'cover_alt', 'category_id', 'brand_id',
        'suitable_services', 'seo_title', 'seo_description',
        'is_published', 'published_at',
        'content_status', 'reviewed_by', 'reviewed_at',
        'similarity_ack_by', 'similarity_ack_at', 'similarity_pct',
    ];

    protected $casts = [
        'is_published'       => 'boolean',
        'published_at'       => 'datetime',
        'content_updated_at' => 'datetime',
        'reviewed_at'        => 'datetime',
        'similarity_ack_at'  => 'datetime',
        'suitable_services'  => 'array',
    ];

    /** الحقول اللي تغييرها = تعديل حقيقي في المحتوى (بيحرّك content_updated_at). */
    public const CONTENT_FIELDS = [
        'title_ar', 'excerpt', 'body', 'cover', 'category_id',
        'seo_title', 'seo_description', 'suitable_services',
    ];

    /**
     * العمود موجود في الداتابيز؟ (بيحمي لو الكود اترفع قبل ما الـ migration يتشغّل
     * على السيرفر — الموقع بيفضل شغّال وبيرجع لتاريخ النشر لحد ما تتشغّل.)
     */
    public static function supportsContentTimestamp(): bool
    {
        static $has = null;

        if ($has === null) {
            try {
                $has = \Illuminate\Support\Facades\Schema::hasColumn('posts', 'content_updated_at');
            } catch (\Throwable) {
                $has = false;
            }
        }

        return $has;
    }

    /** اسم العمود اللي الـ lastmod و dateModified بيتحسبوا منه. */
    public static function contentTimestampColumn(): string
    {
        return self::supportsContentTimestamp() ? 'content_updated_at' : 'updated_at';
    }

    protected static function booted(): void
    {
        // dateModified و lastmod بيتبعوا الحقل ده، فمابيتحرّكش إلا لما المحتوى
        // نفسه يتغيّر — مش مع أي حفظ عادي أو إعادة توليد.
        static::saving(function (self $post) {
            if (! self::supportsContentTimestamp()) {
                return;
            }

            if ($post->exists && $post->isDirty(self::CONTENT_FIELDS)) {
                $post->content_updated_at = now();
            }

            if (! $post->content_updated_at) {
                $post->content_updated_at = $post->published_at ?: now();
            }
        });
    }

    /** تاريخ آخر تحديث حقيقي للمحتوى (fallback على تاريخ النشر). */
    public function contentUpdatedAt(): ?\Illuminate\Support\Carbon
    {
        if (! self::supportsContentTimestamp()) {
            return $this->published_at;
        }

        return $this->content_updated_at ?: $this->published_at;
    }

    /** الحقول اللي بتتفحص للـ TODO وتدخل في حساب التشابه. */
    /** النص البديل لصورة الغلاف: «وصف الصورة» من الداشبورد لو مكتوب، وإلا عنوان المقال. */
    public function coverAlt(): string
    {
        return trim((string) $this->cover_alt) ?: (string) $this->title_ar;
    }

    public function reviewableTextFields(): array
    {
        return ['title_ar', 'excerpt', 'body', 'seo_title', 'seo_description'];
    }

    public function reviewTypeLabel(): string
    {
        return 'مقال';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'category_id');
    }

    /** الماركة اللي المقالة عنها (اختياري). */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** الماركة لو منشورة بس (عشان المسار والبوكس مايودّوش على 404). */
    public function publishedBrand(): ?Brand
    {
        $brand = $this->brand;

        return $brand && $brand->is_published ? $brand : null;
    }

    /**
     * محتوى المقال كامل كفاية إنه يتنشر؟
     * لازم: عنوان + ملخّص + متن + تصنيف. الناقص بيفضل مسوّدة => 404 + noindex + بره السايت ماب.
     */
    public function hasCompleteContent(): bool
    {
        return filled($this->title_ar)
            && filled($this->excerpt)
            && filled($this->body)
            && filled($this->category_id);
    }

    /** المحتوى المعالَج: HTML + فهرس محتويات من H2 + وقت القراءة. */
    public function content(): ArticleContent
    {
        return ArticleContent::fromMarkdown((string) $this->body);
    }

    /**
     * مقالات ذات صلة: نفس الماركة الأول (لو المقالة مربوطة بماركة)، وبعدها نفس التصنيف، وتكمّل من الأحدث.
     * مقالة ماركة عمرها ما تعرض مقالات ماركة تانية (مقالة شارب مابتجيبش كاريير): التكملة من المقالات العامة بس.
     * والمقالة العامة بتعرض مقالات عامة بس.
     */
    public function relatedPosts(int $limit = 3): Collection
    {
        $base = static::query()->published()->where('id', '!=', $this->id)
            ->where(fn ($q) => $this->brand_id
                ? $q->whereNull('brand_id')->orWhere('brand_id', $this->brand_id)
                : $q->whereNull('brand_id'));

        $picked = new Collection();
        if ($this->brand_id) {
            $picked = (clone $base)->where('brand_id', $this->brand_id)
                ->orderByDesc('published_at')->limit($limit)->get();
        }

        if ($picked->count() < $limit) {
            $picked = $picked->concat((clone $base)->where('category_id', $this->category_id)
                ->whereNotIn('id', $picked->pluck('id'))
                ->orderByDesc('published_at')->limit($limit - $picked->count())->get());
        }

        if ($picked->count() >= $limit) {
            return $picked;
        }

        $fill = (clone $base)->whereNotIn('id', $picked->pluck('id'))
            ->orderByDesc('published_at')->limit($limit - $picked->count())->get();

        return $picked->concat($fill);
    }
}
