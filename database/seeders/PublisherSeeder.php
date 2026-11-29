<?php

namespace Database\Seeders;

use App\Models\Publisher;
use Illuminate\Database\Seeder;

class PublisherSeeder extends Seeder
{
    /**
     * Publisher name => [currency code, subjects it publishes].
     * BookSeeder and SupplierSeeder read this map too.
     */
    public const PUBLISHERS = [
        'Oxford University Press' => ['GBP', ['english', 'math', 'science']],
        'Cambridge University Press' => ['GBP', ['english', 'math', 'physics', 'chemistry', 'biology']],
        'Pearson Education' => ['GBP', ['english', 'math', 'computer']],
        'Macmillan Education' => ['USD', ['english', 'science']],
        'National Geographic Learning' => ['USD', ['english', 'geography', 'science']],
        'McGraw Hill' => ['USD', ['math', 'physics', 'chemistry', 'biology', 'computer']],
        'Hachette FLE' => ['EUR', ['french']],
        'CLE International' => ['EUR', ['french']],
        'Nahdet Misr' => ['EGP', ['arabic', 'religion', 'social_studies', 'math', 'science']],
        'Dar El Shorouk' => ['EGP', ['arabic', 'history', 'geography', 'art']],
        'El Moaser' => ['EGP', ['math', 'science', 'english', 'arabic', 'computer']],
        'El Adwaa' => ['EGP', ['physics', 'chemistry', 'biology', 'social_studies', 'religion', 'other']],
    ];

    public function run(): void
    {
        foreach (array_keys(self::PUBLISHERS) as $name) {
            Publisher::firstOrCreate(['name' => $name]);
        }
    }
}
