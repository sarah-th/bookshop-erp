<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            'EGP' => 'Egyptian Pound',
            'USD' => 'US Dollar',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
        ];

        foreach ($currencies as $code => $name) {
            Currency::firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
