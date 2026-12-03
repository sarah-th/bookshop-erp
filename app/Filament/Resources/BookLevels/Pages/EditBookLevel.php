<?php

namespace App\Filament\Resources\BookLevels\Pages;

use App\Filament\Resources\BookLevels\BookLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBookLevel extends EditRecord
{
    protected static string $resource = BookLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BookLevelResource::guardDelete(DeleteAction::make()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
