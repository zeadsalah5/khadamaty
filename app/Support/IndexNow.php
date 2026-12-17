<?php

namespace App\Support;

use App\Models\AreaServicePage;
use App\Models\BrandServicePage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow (Bing وYandex وغيرهم): بنبلّغ محركات البحث بالروابط اللي اتضافت أو اتعدّلت أو اتشالت.
 *
 * - المفتاح في الإعدادات (indexnow_key) وبيتعرض على /{key}.txt (IndexNowKeyController).
 * - التفعيل من الداشبورد (indexnow_enabled)، وبيشتغل في الإنتاج بس.
 * - الروابط بتتجمّع طول الريكوست وبتتبعت مرة واحدة بعد ما الرد يوصل للزائر/الأدمن (terminating)،
 *   فالحفظ في الداشبورد مابيستناش Bing. أي خطأ بيتسجّل في اللوج ومابيكسرش حاجة.
 */
class IndexNow
{
    public const ENDPOINT = 'https://api.indexnow.org/indexnow';

    /** @var array<string, true> */
    protected static array $pending = [];

    protected static bool $hooked = false;

    public static function key(): string
    {
        $key = trim((string) Settings::get('indexnow_key'));

        return preg_match('/^[A-Za-z0-9-]{8,128}$/', $key) ? $key : '';
    }

    public static function enabled(): bool
    {
        return (bool) Settings::get('indexnow_enabled')
            && static::key() !== ''
            && app()->environment('production');
    }

    public static function host(): string
    {
        return (string) parse_url(app(Seo::class)->baseUrl(), PHP_URL_HOST);
    }

    /** رابط صفحة الموديل على الموقع (مسار يبدأ بـ /) — null لو مالوش صفحة عامة. */
    public static function pathFor(Model $model): ?string
    {
        if ($model instanceof AreaServicePage || $model instanceof BrandServicePage) {
            return rescue(fn () => $model->path(), null, false);
        }

        $prefix = match (class_basename($model)) {
            'Service' => '/services/',
            'Area'    => '/areas/',
            'Brand'   => '/brands/',
            'Post'    => '/blog/',
            'Project' => '/portfolio/',
            default   => null,
        };

        return $prefix ? $prefix . $model->getRouteKey() : null;
    }

    /**
     * بعد حفظ/حذف موديل: لو صفحته منشورة (أو كانت منشورة واتشالت) بنضيف رابطها للطابور.
     */
    public static function queueModel(Model $model, bool $deleted = false): void
    {
        if (! static::enabled()) {
            return;
        }

        // منشورة دلوقتي، أو كانت منشورة قبل الحفظ (اتلغى نشرها أو اتحذفت) => Bing يعيد الزحف.
        $published = (bool) ($model->getAttribute('is_published') ?? false);
        $wasPublished = (bool) ($model->getOriginal('is_published') ?? false);
        if (! $published && ! $wasPublished) {
            return;
        }

        if ($path = static::pathFor($model)) {
            static::queue(rtrim(app(Seo::class)->baseUrl(), '/') . $path);
        }
    }

    public static function queue(string $url): void
    {
        static::$pending[$url] = true;

        if (! static::$hooked) {
            static::$hooked = true;
            app()->terminating(function () {
                $urls = array_keys(static::$pending);
                static::$pending = [];
                static::$hooked = false;
                if ($urls) {
                    static::submit($urls);
                }
            });
        }
    }

    /**
     * بيبعت الروابط لـ IndexNow (لحد 10,000 في الطلب). بيرجّع كود الرد (0 لو مااتبعتش).
     *
     * @param  array<int, string>  $urls
     */
    public static function submit(array $urls, bool $force = false): int
    {
        if (! $force && ! static::enabled()) {
            return 0;
        }

        $key = static::key();
        $host = static::host();
        $base = rtrim(app(Seo::class)->baseUrl(), '/');
        $urls = array_values(array_unique(array_filter(
            $urls,
            fn ($u) => is_string($u) && parse_url($u, PHP_URL_HOST) === $host
        )));

        if ($key === '' || $host === '' || $urls === []) {
            return 0;
        }

        $status = 0;
        foreach (array_chunk($urls, 10000) as $chunk) {
            try {
                $response = Http::timeout(10)->acceptJson()->asJson()->post(self::ENDPOINT, [
                    'host'        => $host,
                    'key'         => $key,
                    'keyLocation' => $base . '/' . $key . '.txt',
                    'urlList'     => $chunk,
                ]);
                $status = $response->status();
            } catch (\Throwable $e) {
                Log::warning('IndexNow: فشل الإرسال', ['error' => $e->getMessage()]);
                $status = 0;
            }
        }

        // آخر إرسال بيظهر في الداشبورد (تبويب SEO).
        rescue(fn () => Settings::set(
            'indexnow_last',
            now()->format('Y-m-d H:i') . ' — ' . count($urls) . ' رابط — رد ' . ($status ?: 'مفيش رد'),
            'seo'
        ), null, false);

        if (! in_array($status, [200, 202], true)) {
            Log::warning('IndexNow: رد غير متوقع', ['status' => $status, 'count' => count($urls)]);
        }

        return $status;
    }
}
