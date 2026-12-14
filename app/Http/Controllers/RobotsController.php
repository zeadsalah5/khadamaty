<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Response;

/**
 * robots.txt — زواحف البحث العادية + زواحف الـ AI (GEO) بأسمائها.
 *
 * مهم: الزاحف اللي ليه قسم باسمه بيتجاهل قسم «*» تماماً، فكل قسم AI بيكرّر نفس قواعد المنع
 * (لوحة التحكم، السلة، الحساب، Livewire…) — غير كده GPTBot مثلاً كان هيتسمح له بـ /admin.
 * صفحات الإعلانات /lp/* مش ممنوعة هنا عمداً: هي noindex، ولازم تتزحف عشان الـ noindex يتقري.
 */
class RobotsController extends Controller
{
    /** زواحف البحث بالـ AI والمحركات التوليدية — مرحّب بيها صراحةً. */
    protected const AI_AGENTS = [
        'OAI-SearchBot', 'ChatGPT-User', 'GPTBot',
        'PerplexityBot', 'Perplexity-User',
        'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
        'Google-Extended', 'Applebot-Extended',
    ];

    /** الصفحات الممنوعة لكل الزواحف (لوحات تحكم ومعاملات وحسابات — كلها noindex أصلاً). */
    protected const DISALLOW = [
        '/admin', '/vendor-dashboard', '/livewire/', '/api/',
        '/cart', '/checkout', '/order/', '/track',
        '/account', '/wishlist', '/compare', '/login', '/register',
    ];

    /** نسخ من نفس الصفحة بباراميترات تتبّع (الأصل بيتزحف عادي). */
    protected const DISALLOW_PARAMS = ['/*?*utm_', '/*?*fbclid=', '/*?*gclid='];

    public function __invoke(): Response
    {
        $base = rtrim(app(Seo::class)->baseUrl(), '/');

        if (! app()->environment('production')) {
            // غير الإنتاج: احجب الموقع كله من الأرشفة.
            return $this->text("User-agent: *\nDisallow: /\n");
        }

        $rules = array_merge(
            ['Allow: /', 'Allow: /llms.txt', 'Allow: /llms-full.txt'],
            array_map(fn ($p) => 'Disallow: ' . $p, self::DISALLOW),
            array_map(fn ($p) => 'Disallow: ' . $p, self::DISALLOW_PARAMS),
        );

        $L = [];
        $L[] = '# ==========================================';
        $L[] = '# Default Crawlers (Google, Bing, etc.)';
        $L[] = '# ==========================================';
        $L[] = 'User-agent: *';
        array_push($L, ...$rules);
        // إعلان صريح بالموافقة على استخدام الـ AI (معيار Content-Signal — IETF draft).
        $L[] = 'Content-Signal: ai-train=yes, search=yes, ai-retrieval=yes';
        $L[] = '';
        $L[] = '# ==========================================';
        $L[] = '# AI Search & Generative Engine Crawlers (GEO)';
        $L[] = '# ==========================================';
        foreach (self::AI_AGENTS as $agent) {
            $L[] = 'User-agent: ' . $agent;
            array_push($L, ...$rules);
            $L[] = '';
        }
        $L[] = '# ==========================================';
        $L[] = '# Sitemaps';
        $L[] = '# ==========================================';
        $L[] = 'Sitemap: ' . $base . '/sitemap.xml';

        return $this->text(implode("\n", $L) . "\n");
    }

    protected function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
