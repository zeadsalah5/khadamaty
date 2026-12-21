<?php

namespace App\Filament\Resources\CustomerRecordResource\Pages;

use App\Filament\Resources\Concerns\AcceptsSaveOnCreate;
use App\Filament\Resources\CustomerRecordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomerRecord extends CreateRecord
{
    use AcceptsSaveOnCreate;

    protected static string $resource = CustomerRecordResource::class;

    /** بعد الحفظ يرجع للقايمة (أسرع لتسجيل أكتر من عميل). */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
