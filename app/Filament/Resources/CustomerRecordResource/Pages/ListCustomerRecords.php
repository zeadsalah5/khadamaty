<?php

namespace App\Filament\Resources\CustomerRecordResource\Pages;

use App\Filament\Resources\CustomerRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCustomerRecords extends ListRecords
{
    protected static string $resource = CustomerRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('عميل جديد')];
    }
}
