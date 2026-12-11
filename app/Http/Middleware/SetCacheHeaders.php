<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache-Control خفيف للصفحات العامة.
 *
 * private (المتصفح بس): صفحات الخدمات/المناطق/الماركات فيها فورم حجز بتوكن @csrf،
 * فممنوع تتخزّن في كاش مشترك (بروكسي/CDN) يوزّع نفس التوكن على زوار مختلفين.
 *
 * بيتطبّق بس على GET/HEAD اللي رجعت 200. مابيتحطّش على الرئيسية ولا الحجز
 * (علشان توكن الـ @csrf مايتخزّنش ويكسر الفورم — 419). ومابيلمسش أي رد فيه
 * Set-Cookie جديد (زي أول زيارة بتبدأ session) علشان مايتكاش في shared cache.
 */
class SetCacheHeaders
{
    public function __construct(protected int $maxAge = 300) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // معاينة مسوّدة (أدمن): noindex على مستوى الـ header + منع أي كاش عام.
        if ($request->attributes->get('draft_preview')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

            return $response;
        }

        $isSafe = in_array($request->getMethod(), ['GET', 'HEAD'], true);
        $hasSetCookie = $response->headers->has('Set-Cookie');

        // رد فيه رسالة flash لمرة واحدة (نجاح/أخطاء فورم): ممنوع يتكاش، وإلا الرسالة
        // بترجع تظهر لو الزائر فتح الصفحة تاني خلال الـ max-age.
        if ($isSafe && $request->hasSession()
            && (! empty($request->session()->get('_flash.old', [])) || $request->session()->has('errors'))) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

            return $response;
        }

        if ($isSafe && $response->getStatusCode() === 200 && ! $hasSetCookie) {
            $response->headers->set(
                'Cache-Control',
                "private, max-age={$this->maxAge}"
            );
        }

        return $response;
    }
}
