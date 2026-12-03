<?php

namespace App\Filament\Support;

use App\Models\PaymentMethod;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

/**
 * The payment-method field, column and filter shared by the clients, suppliers
 * and statement resources (methods come from the payment_methods table).
 */
class PaymentMethodFields
{
    /** Form select. Lists active methods, plus the record's current one even if it was deactivated. */
    public static function select(bool $withDefault = true): Select
    {
        return Select::make('payment_method_id')
            ->label(__('Payment Method'))
            ->options(fn (?\Illuminate\Database\Eloquent\Model $record) => PaymentMethod::options($record?->payment_method_id))
            ->default(fn () => $withDefault ? PaymentMethod::defaultId() : null)
            ->required()
            ->searchable()
            ->native(false);
    }

    /** Table badge with the method's name in the current language. */
    public static function column(): TextColumn
    {
        return TextColumn::make('paymentMethod.name')
            ->label(__('Payment Method'))
            ->formatStateUsing(fn ($state, $record) => $record->paymentMethod?->label ?? $state)
            ->badge()
            ->color('gray')
            ->sortable();
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('payment_method_id')
            ->label(__('Payment Method'))
            ->options(fn () => PaymentMethod::query()->orderBy('id')->get()->pluck('label', 'id')->all());
    }
}
