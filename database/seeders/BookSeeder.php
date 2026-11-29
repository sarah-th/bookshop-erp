<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\BookLevel;
use App\Models\Book;
use App\Models\Currency;
use App\Models\Publisher;
use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    private const LEVEL_NAMES = [
        'kg' => 'KG', 'play' => 'Playgroup', 'primary' => 'Primary', 'prep' => 'Preparatory',
    ];

    private const COST_RANGES = [
        'EGP' => [60, 450],
        'USD' => [9, 48],
        'GBP' => [8, 42],
        'EUR' => [9, 45],
    ];

    /**
     * Books start with zero stock: PurchaseInvoiceSeeder adds stock and
     * InvoiceSeeder removes it, so quantities always match the documents.
     */
    public function run(): void
    {
        $currencies = Currency::pluck('id', 'code');
        $levels = BookLevel::cases();

        foreach (PublisherSeeder::PUBLISHERS as $publisherName => [$currencyCode, $subjects]) {
            $publisher = Publisher::where('name', $publisherName)->firstOrFail();

            $supplierNames = array_keys(array_filter(
                SupplierSeeder::SUPPLIERS,
                fn ($codes) => in_array($currencyCode, $codes, true),
            ));
            $supplierIds = Supplier::whereIn('name', $supplierNames)->pluck('id')->all();

            foreach ($subjects as $subject) {
                foreach (Rand::pickMany($levels, Rand::int(2, 4)) as $level) {
                    $types = Rand::chance(40) ? ['Student Book', 'Workbook'] : ['Student Book'];

                    foreach ($types as $type) {
                        [$min, $max] = self::COST_RANGES[$currencyCode];
                        $cost = Rand::float($min, $max);

                        Book::create([
                            'name' => sprintf('%s %s – %s (%s)', $this->subjectName($subject), $this->levelName($level), $type, $publisherName),
                            'isbn' => Rand::isbn13(),
                            'supplier_id' => Rand::pick($supplierIds),
                            'publisher_id' => $publisher->id,
                            'level' => $level,
                            'category' => $subject,
                            'current_quantity' => 0,
                            'cost' => $type === 'Workbook' ? round($cost * 0.6, 2) : $cost,
                            'currency_id' => $currencies[$currencyCode],
                        ]);
                    }
                }
            }
        }
    }

    private function subjectName(string $subject): string
    {
        return Str::of($subject)->replace('_', ' ')->title();
    }

    private function levelName(BookLevel $level): string
    {
        return self::LEVEL_NAMES[$level->value]
            ?? Str::of($level->value)->replace('_', ' ')->title();
    }
}
