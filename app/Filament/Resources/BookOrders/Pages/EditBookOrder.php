<?php

namespace App\Filament\Resources\BookOrders\Pages;

use App\Filament\Resources\BookOrders\BookOrderResource;
use App\Filament\Support\FilamentAuth;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBookOrder extends EditRecord
{
    protected static string $resource = BookOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => FilamentAuth::isAdmin()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
