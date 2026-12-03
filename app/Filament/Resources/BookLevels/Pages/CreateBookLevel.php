<?php

namespace App\Filament\Resources\BookLevels\Pages;

use App\Filament\Resources\BookLevels\BookLevelResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBookLevel extends CreateRecord
{
    protected static string $resource = BookLevelResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
