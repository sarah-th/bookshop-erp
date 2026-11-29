<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Models\Book;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seeds a full year of demo data for testing reports.
     *
     * Intended for an empty database:  php artisan migrate:fresh --seed
     * (migrate:fresh DROPS ALL TABLES — back up real data first.)
     */
    public function run(): void
    {
        if ((Book::exists() || Invoice::exists() || PurchaseInvoice::exists())
            && ! $this->command->confirm('The database already has books/invoices. Add demo data on top of it?', false)) {
            $this->command->warn('Seeding cancelled. Use "php artisan migrate:fresh --seed" on a database you can wipe.');

            return;
        }

        // Fixed seed so names, prices and quantities stay mostly the same between runs.
        Rand::seed(2026);

        DB::transaction(fn () => $this->call([
            UserSeeder::class,
            CurrencySeeder::class,
            PublisherSeeder::class,
            SupplierSeeder::class,
            ClientSeeder::class,
            BookSeeder::class,
            PurchaseInvoiceSeeder::class,
            QuotationSeeder::class,
            InvoiceSeeder::class,
            AccountStatementSeeder::class,
        ]));
    }
}
