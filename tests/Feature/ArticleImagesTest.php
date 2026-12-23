<?php

namespace Tests\Feature;

use App\Support\ArticleContent;
use Tests\TestCase;

/** صور المتن: lazy + async دايماً، وwidth/height من الملف لو محلية. */
class ArticleImagesTest extends TestCase
{
    public function test_inline_images_get_lazy_and_real_dimensions(): void
    {
        $html = ArticleContent::fromMarkdown("![محلية](/images/og-image.jpg)\n\n![بره](https://example.com/x.jpg)")->html;
        [$w, $h] = getimagesize(public_path('images/og-image.jpg'));

        $this->assertStringContainsString('src="/images/og-image.jpg" alt="محلية" loading="lazy" decoding="async" width="' . $w . '" height="' . $h . '"', $html);
        $this->assertStringContainsString('src="https://example.com/x.jpg" alt="بره" loading="lazy" decoding="async" />', $html);
    }
}
