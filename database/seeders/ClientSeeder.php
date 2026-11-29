<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\ClientType;
use App\Enums\PaymentMethod;
use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $schools = [
            'Al Nour International School', 'Green Valley Language School', 'Modern Education Schools',
            'Sunrise British School', 'El Salam Experimental School', 'Horizon American School',
            'Lycée Al Hourreya', 'Future Generation Schools', 'Al Manara Language School',
            'Pyramids International School', 'Nile Valley Academy', 'Golden Gate School',
            'Al Rowad Language School', 'Bright Stars Nursery & KG', 'New Cairo British School',
        ];

        $companies = [
            'Bright Minds Bookstore', 'Knowledge Corner Library', 'El Diwan Book Trading',
            'Smart Kids Learning Center', 'Academia Tutoring Center', 'Al Fajr Stationery & Books',
            'Edu Plus Training Center', 'Read & Grow Bookshop', 'Campus Books Trading', 'Wisdom House Library',
        ];

        $cities = ['New Cairo', 'Nasr City, Cairo', 'Sheikh Zayed, Giza', '6th of October, Giza', 'Maadi, Cairo', 'Smouha, Alexandria', 'Tanta, Gharbia', 'Zagazig, Sharqia'];

        $clients = array_merge(
            array_map(fn ($name) => [$name, ClientType::SCHOOL], $schools),
            array_map(fn ($name) => [$name, ClientType::COMPANY], $companies),
        );

        foreach ($clients as $i => [$name, $type]) {
            Client::firstOrCreate(
                ['email' => 'client'.($i + 1).'@clients.test'],
                [
                    'name' => $name,
                    'type' => $type,
                    'phone' => Rand::phone(),
                    'address' => Rand::address($cities),
                    'payment_method' => Rand::pick([
                        PaymentMethod::CASH, PaymentMethod::CASH, PaymentMethod::BANK_TRANSFER,
                        PaymentMethod::BANK_TRANSFER, PaymentMethod::CHEQUE, PaymentMethod::CREDIT,
                    ]),
                ],
            );
        }
    }
}
