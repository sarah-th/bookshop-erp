<?php

namespace App\Filament\Pages;

use App\Filament\Support\FilamentAuth;
use App\Models\CompanySetting;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * General company details (name, address, phone, fax, email, website), printed on
 * invoices, quotations, purchase invoices, reports and the website. Admins only.
 */
class CompanySettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $slug = 'company-settings';

    protected string $view = 'filament.pages.company-settings';

    public ?array $data = [];

    public static function getNavigationGroup(): string { return __('Settings'); }
    public static function getNavigationLabel(): string { return __('Company Settings'); }

    public function getTitle(): string
    {
        return __('Company Settings');
    }

    public static function canAccess(): bool
    {
        return FilamentAuth::isAdmin();
    }

    public function mount(): void
    {
        $this->form->fill(CompanySetting::query()->first()?->attributesToArray() ?? ['name' => config('app.name')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Company Details'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                    ]),

                Section::make(__('Contact Information'))
                    ->description(__('Printed on invoices, quotations, purchase invoices, reports and the website. Empty fields are not printed.'))
                    ->schema([
                        Textarea::make('address')
                            ->label(__('Address'))
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('phone')
                            ->label(__('Phone'))
                            ->tel()
                            ->maxLength(255),

                        TextInput::make('fax')
                            ->label(__('Fax'))
                            ->tel()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->maxLength(255),

                        TextInput::make('website')
                            ->label(__('Website'))
                            ->maxLength(255)
                            ->placeholder('www.example.com'),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        $settings = CompanySetting::query()->first() ?? new CompanySetting;
        $settings->fill($data)->save();

        Notification::make()->title(__('Saved'))->success()->send();
    }
}
