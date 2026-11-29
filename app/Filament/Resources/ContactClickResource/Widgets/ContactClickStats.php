<?php

namespace App\Filament\Resources\ContactClickResource\Widgets;

use App\Filament\Resources\ContactClickResource\Pages\ListContactClicks;
use App\Support\VisitAttribution;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** أرقام بتتغيّر مع الفلاتر (الفترة/التاريخ/النوع/المصدر) المختارة في الجدول. */
class ContactClickStats extends BaseWidget
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ListContactClicks::class;
    }

    protected function getStats(): array
    {
        $q = fn () => $this->getPageTableQuery()->clone();
        $calls = $q()->where('type', 'call')->count();
        $wa = $q()->where('type', 'whatsapp')->count();
        $adsCalls = VisitAttribution::scopeSource($q()->where('type', 'call'), 'ads')->count();
        $adsWa = VisitAttribution::scopeSource($q()->where('type', 'whatsapp'), 'ads')->count();

        return [
            Stat::make('الكل (اتصال + واتساب)', $calls + $wa)->description('حسب الفلاتر المختارة')->color('primary'),
            Stat::make('📞 اتصالات', $calls)->description("منها من الإعلان: {$adsCalls}")->color('success'),
            Stat::make('💬 واتساب', $wa)->description("منها من الإعلان: {$adsWa}")->color('info'),
            Stat::make('📣 من إعلانات Google', $adsCalls + $adsWa)->description('اتصال + واتساب من زوّار الإعلان')->color('danger'),
        ];
    }
}
