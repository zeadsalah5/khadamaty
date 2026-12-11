<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProject extends CreateRecord
{
    use \App\Filament\Resources\Concerns\AcceptsSaveOnCreate;

    protected static string $resource = ProjectResource::class;
}
