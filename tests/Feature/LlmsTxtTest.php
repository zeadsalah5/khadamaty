<?php

namespace Tests\Feature;

use App\Support\LlmsTextFormatter as F;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /llms.txt و /llms-full.txt (llmstxt.org): نصّي، محايد تجاه التوكيل، أسماء الشركة،
 * من غير قصّ وسط كلمة، ومفيش URL متكرر، والنسخة الرشيقة في حدود 2,500 كلمة.
 */
class LlmsTxtTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_llms_txt_renders_as_plain_text(): void
    {
        $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee('# خدماتي للتكييفات (Khadamaty AC)', false)
            ->assertSee('> شركة خدماتي للتكييفات', false)
            ->assertSee('> Khadamaty AC', false)
            ->assertSee('شركة خدماتي لخدمات التكييف', false)
            ->assertSee('شركة خدماتي للتكيف', false)
            ->assertSee('## الخدمات', false)
            ->assertSee('/services/', false)
            ->assertSee('النسخة الكاملة (كل الصفحات والأسئلة): ', false)
            ->assertSee('آخر تحديث (Last updated): ', false)
            ->assertSee('## أسئلة سريعة / Quick Q&A', false)
            ->assertDontSee('منصة', false);

        // رابط النسخة الكاملة في «معلومات أساسية» مش في Optional
        $body = $this->get('/llms.txt')->getContent();
        $this->assertLessThan(strpos($body, '## الخدمات'), strpos($body, '/llms-full.txt'));
    }

    public function test_llms_files_are_neutral_on_agency(): void
    {
        foreach (['/llms.txt', '/llms-full.txt'] as $path) {
            $this->assertStringNotContainsString('توكيل', $this->get($path)->getContent(), $path);
        }
    }

    public function test_no_duplicate_urls_and_size_limits(): void
    {
        foreach (['/llms.txt', '/llms-full.txt'] as $path) {
            $body = $this->get($path)->assertOk()->getContent();
            preg_match_all('/\]\((https?:[^)]+)\)/u', $body, $m);
            $this->assertSame(count($m[1]), count(array_unique($m[1])), $path . ' فيه URL متكرر');
            $this->assertStringNotContainsString("\r", $body);
        }

        $words = count(preg_split('/\s+/u', trim($this->get('/llms.txt')->getContent())));
        $this->assertLessThanOrEqual(2500, $words);
    }

    public function test_full_file_has_extra_sections(): void
    {
        $this->get('/llms-full.txt')->assertOk()
            ->assertSee('## الخدمات', false)
            ->assertSee('## الأسعار والضمان والأدوات', false)
            ->assertDontSee('## Optional', false);
    }

    public function test_formatter_cleans_and_never_cuts_a_word(): void
    {
        $this->assertSame('سطر واحد نضيف لينك عريض', F::clean("<p>سطر\r\n  واحد</p> **نضيف** [لينك](/x) __عريض__"));

        $long = str_repeat('التجمع الخامس منطقة واسعة فيها كمبوندات كتير ', 12);
        $out = F::summary($long, 240);
        $this->assertLessThanOrEqual(241, mb_strlen($out));
        $this->assertStringEndsWith('…', $out);
        $kept = rtrim(mb_substr($out, 0, -1));
        $this->assertStringStartsWith($kept, trim(preg_replace('/\s+/u', ' ', $long)));
        $lastWord = mb_substr($kept, mb_strrpos($kept, ' ') + 1);
        $this->assertContains($lastWord, ['التجمع', 'الخامس', 'منطقة', 'واسعة', 'فيها', 'كمبوندات', 'كتير']);

        $sentences = str_repeat('جملة أولى كاملة عن الخدمة. ', 5) . str_repeat('كلام طويل من غير نقطة ', 20);
        $this->assertStringEndsWith('.', F::summary($sentences, 240));

        $this->assertSame('قصير', F::summary('قصير'));
        $this->assertLessThanOrEqual(91, mb_strlen(F::anchor(str_repeat('عنوان طويل ', 20))));
    }

    public function test_formatter_dedups_urls(): void
    {
        $f = new F();
        $this->assertNotNull($f->item('أ', 'https://x.test/a', 'وصف'));
        $this->assertNull($f->item('ب', 'https://x.test/a/', 'وصف تاني'));
        $this->assertSame('- [ج](https://x.test/c): د', $f->item('ج', 'https://x.test/c', 'د'));
    }
}
