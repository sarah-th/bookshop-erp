<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\PaymentMethod;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Supplier name => currencies it trades in. Importers bring foreign books,
     * local distributors supply Egyptian publishers.
     */
    public const SUPPLIERS = [
        'Global Books Import Co.' => ['GBP', 'USD'],
        'Delta Educational Imports' => ['GBP', 'USD', 'EUR'],
        'Francophone Books Distribution' => ['EUR'],
        'Cairo Book Distributors' => ['EGP'],
        'Nile Educational Supplies' => ['EGP'],
        'Alexandria Book House' => ['EGP'],
        'Al Ahram Distribution' => ['EGP'],
        'Future Learning Supplies' => ['EGP', 'USD'],
    ];

    public function run(): void
    {
        $cities = ['Nasr City, Cairo', 'Dokki, Giza', 'Heliopolis, Cairo', 'Smouha, Alexandria', 'Maadi, Cairo', 'Mansoura, Dakahlia'];

        foreach (array_keys(self::SUPPLIERS) as $i => $name) {
            Supplier::firstOrCreate(
                ['email' => 'supplier'.($i + 1).'@suppliers.test'],
                [
                    'name' => $name,
                    'phone' => Rand::phone(),
                    'address' => Rand::address($cities),
                    'payment_method' => Rand::pick([
                        PaymentMethod::BANK_TRANSFER, PaymentMethod::BANK_TRANSFER,
                        PaymentMethod::CHEQUE, PaymentMethod::CREDIT, PaymentMethod::CASH,
                    ]),
                ],
            );
        }
    }
}
