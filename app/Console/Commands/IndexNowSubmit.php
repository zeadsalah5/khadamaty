<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use App\Support\IndexNow;
use Illuminate\Console\Command;

/**
 * بيبعت كل روابط السايت ماب لـ IndexNow مرة واحدة (مثلاً بعد أول تفعيل أو بعد تعديل كبير).
 * التعديلات العادية بعد كده بتتبعت لوحدها من الـ observer.
 */
class IndexNowSubmit extends Command
{
    protected $signature = 'khadamaty:indexnow-submit {--dry-run : اعرض الروابط من غير إرسال}';

    protected $description = 'إرسال كل روابط السايت ماب لـ IndexNow (Bing وغيره)';

    public function handle(): int
    {
        $urls = app(SitemapController::class)->allUrls();
        $this->info(count($urls) . ' رابط في السايت ماب.');

        if ($this->option('dry-run')) {
            foreach (array_slice($urls, 0, 20) as $u) {
                $this->line($u);
            }

            return self::SUCCESS;
        }

        if (! IndexNow::enabled()) {
            $this->warn('IndexNow مش مفعّل (أو مفيش مفتاح، أو مش بيئة إنتاج). مااتبعتش حاجة.');

            return self::FAILURE;
        }

        $status = IndexNow::submit($urls);
        $this->info('رد IndexNow: ' . ($status ?: 'مفيش رد'));

        return in_array($status, [200, 202], true) ? self::SUCCESS : self::FAILURE;
    }
}
