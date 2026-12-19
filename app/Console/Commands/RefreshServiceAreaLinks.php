<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Support\ServiceAreaLinks;
use Illuminate\Console\Command;

/** بيكمّل سطر روابط المناطق في محتوى كل خدمة بكل صفحات (منطقة × الخدمة) المنشورة. */
class RefreshServiceAreaLinks extends Command
{
    protected $signature = 'khadamaty:refresh-area-links {--dry-run : اعرض اللي هيتغيّر من غير حفظ}';

    protected $description = 'تحديث روابط المناطق في محتوى الخدمات (قسم «في كل مناطق الخدمة»)';

    public function handle(): int
    {
        foreach (Service::query()->published()->get() as $service) {
            $body = ServiceAreaLinks::refreshedBody($service);
            if ($body === null) {
                continue;
            }

            $this->line($service->slug . ': ' . count(ServiceAreaLinks::publishedPages($service)) . ' صفحة منطقة');
            if (! $this->option('dry-run')) {
                ServiceAreaLinks::refresh($service);
            }
        }

        return self::SUCCESS;
    }
}
