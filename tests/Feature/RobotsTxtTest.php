<?php

namespace Tests\Feature;

use Tests\TestCase;

/** robots.txt في الإنتاج: كل زاحف AI ليه قسم باسمه وبيورث نفس المنع (لأنه بيتجاهل «*»). */
class RobotsTxtTest extends TestCase
{
    public function test_production_robots_has_ai_groups_with_same_disallows(): void
    {
        $this->app['env'] = 'production';
        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Allow: /llms-full.txt', $body);
        $this->assertStringContainsString('Disallow: /*?*gclid=', $body);
        $this->assertStringContainsString('Sitemap: ', $body);
        $this->assertStringNotContainsString('Disallow: /lp', $body);

        foreach (['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended', 'OAI-SearchBot'] as $agent) {
            $this->assertMatchesRegularExpression('/User-agent: ' . preg_quote($agent, '/') . '\n(?:(?:Allow|Disallow): [^\n]+\n)*Disallow: \/admin\n/', $body, $agent);
        }
    }

    public function test_non_production_blocks_everything(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
    }
}
