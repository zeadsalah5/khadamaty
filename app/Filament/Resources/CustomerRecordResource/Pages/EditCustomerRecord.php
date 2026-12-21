<?php

namespace App\Filament\Resources\CustomerRecordResource\Pages;

use App\Filament\Resources\CustomerRecordResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCustomerRecord extends EditRecord
{
    protected static string $resource = CustomerRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
