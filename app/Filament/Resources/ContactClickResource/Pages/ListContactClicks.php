<?php

namespace App\Filament\Resources\ContactClickResource\Pages;

use App\Filament\Resources\ContactClickResource;
use App\Filament\Resources\ContactClickResource\Widgets\ContactClickStats;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListContactClicks extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = ContactClickResource::class;

    protected function getHeaderWidgets(): array
    {
        return [ContactClickStats::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 4;
    }
}
