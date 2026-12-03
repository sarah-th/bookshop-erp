<?php

namespace App\Filament\Resources\BookLevels\Pages;

use App\Filament\Resources\BookLevels\BookLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBookLevels extends ListRecords
{
    protected static string $resource = BookLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
