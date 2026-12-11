<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * عمل في معرض الأعمال (Portfolio). بيتدار من الداشبورد.
 * غير المنشور = 404 للزائر (Publishable). الصور على قرص portfolio (WebP).
 *
 * - service_id (اختياري): لينك للخدمة في بلوك «عايز خدمة زي دي؟». فاضي = من غير لينك.
 * - cover_alt / gallery[].alt (اختياري): فاضي = عنوان المشروع زي الأول.
 * - gallery [{image, alt}] هو مصدر صور المعرض، وimages بيتزامن منه تلقائياً عند الحفظ.
 */
class Project extends Model
{
    use Publishable;

    protected $fillable = [
        'slug', 'title', 'service_type', 'area_name', 'service_id', 'summary', 'body',
        'cover', 'cover_alt', 'images', 'gallery', 'completed_at', 'is_featured', 'position', 'is_published',
    ];

    protected $casts = [
        'images'       => 'array',
        'gallery'      => 'array',
        'completed_at' => 'date',
        'is_featured'  => 'boolean',
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        // images (القديم) بيفضل مرآة لـ gallery عشان أي حاجة بتقراه تفضل شغالة.
        static::saving(function (Project $project) {
            if ($project->isDirty('gallery') && is_array($project->gallery)) {
                $project->images = collect($project->gallery)
                    ->map(fn ($item) => is_array($item) ? ($item['image'] ?? null) : null)
                    ->filter()->values()->all();
            }
        });
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** الخدمة المربوطة لو منشورة (عشان اللينك مايوديش على 404)، وإلا null. */
    public function linkedService(): ?Service
    {
        $service = $this->service;

        return $service && $service->is_published ? $service : null;
    }

    /** صور المعرض: [{image, alt}] — من gallery، أو من images للسجلات القديمة. */
    public function galleryItems(): array
    {
        $items = is_array($this->gallery) && $this->gallery !== []
            ? $this->gallery
            : collect($this->images ?? [])->map(fn ($path) => ['image' => $path, 'alt' => null])->all();

        return collect($items)
            ->filter(fn ($item) => is_array($item) && filled($item['image'] ?? null))
            ->values()
            ->all();
    }

    /** رابط صورة الغلاف (أو أول صورة في المعرض) أو null. */
    public function coverUrl(): ?string
    {
        $img = $this->cover ?: ($this->galleryItems()[0]['image'] ?? null);

        return $img ? Storage::disk('portfolio')->url($img) : null;
    }

    /** alt صورة الغلاف: المكتوب، وإلا عنوان المشروع. */
    public function coverAlt(): string
    {
        $alt = $this->cover
            ? $this->cover_alt
            : ($this->galleryItems()[0]['alt'] ?? null);

        return filled($alt) ? trim((string) $alt) : (string) $this->title;
    }

    /** صور المعرض بالرابط والـ alt (فاضي = «العنوان — صورة N» زي الأول). */
    public function galleryImages(): array
    {
        return collect($this->galleryItems())
            ->values()
            ->map(fn ($item, $i) => [
                'url' => Storage::disk('portfolio')->url($item['image']),
                'alt' => filled($item['alt'] ?? null)
                    ? trim((string) $item['alt'])
                    : $this->title . ' — صورة ' . ($i + 1),
            ])
            ->all();
    }

    /** روابط صور المعرض (بترتيبها). */
    public function galleryUrls(): array
    {
        return array_column($this->galleryImages(), 'url');
    }
}
