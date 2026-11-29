<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Carbon;

/**
 * Shared helpers for seeders that create invoices, quotations and payments.
 * Totals are calculated exactly like the Filament forms do.
 */
trait BuildsDocuments
{
    /**
     * @param  array<int, array{book_id:int, quantity:int, unit_price:float, discount:float}>  $lines
     * @return array{items: array<int, array>, subtotal: float, general_discount: float, general_discount_amount: float, total: float}
     */
    protected function calculateTotals(array $lines, float $generalDiscount): array
    {
        $items = array_map(function (array $line) {
            $gross = $line['quantity'] * $line['unit_price'];
            $line['net_value'] = round($gross - ($gross * $line['discount'] / 100), 2);

            return $line;
        }, $lines);

        $subtotal = round(array_sum(array_column($items, 'net_value')), 2);
        $discountAmount = round($subtotal * $generalDiscount / 100, 2);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'general_discount' => $generalDiscount,
            'general_discount_amount' => $discountAmount,
            'total' => round($subtotal - $discountAmount, 2),
        ];
    }

    protected function randomDateBetween(Carbon $from, Carbon $to): Carbon
    {
        $days = max(0, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()));

        return $from->copy()->startOfDay()->addDays(Rand::int(0, $days));
    }

    protected function itemDiscount(): float
    {
        return (float) Rand::pick([0, 0, 0, 0, 5, 5, 10, 15]);
    }

    protected function generalDiscount(): float
    {
        return (float) Rand::pick([0, 0, 0, 2.5, 5, 5, 10]);
    }

    /** Sale price = cost + a 20–45% markup, rounded to the nearest 0.50. */
    protected function salePrice(float $cost): float
    {
        return round($cost * Rand::float(1.20, 1.45) * 2) / 2;
    }

    /** Start of the seeded period: 12 months ago. */
    protected function periodStart(): Carbon
    {
        return now()->subMonths(12)->startOfMonth();
    }
}
