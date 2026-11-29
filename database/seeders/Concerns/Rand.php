<?php

namespace Database\Seeders\Concerns;

/**
 * Minimal random-data helper so the seeders don't need Faker
 * (Faker is a dev dependency and isn't installed with --no-dev).
 */
final class Rand
{
    private const STREETS = [
        'El Tahrir St.', 'Abbas El Akkad St.', 'Makram Ebeid St.', 'El Nasr Rd.', 'Gameat El Dowal St.',
        'El Thawra St.', '26th of July St.', 'El Haram St.', 'Port Said St.', 'El Merghany St.',
        'Mostafa El Nahas St.', 'Road 9', 'El Horreya Rd.', 'Fouad St.', 'El Batal Ahmed Abdel Aziz St.',
    ];

    private static array $isbns = [];

    public static function seed(int $seed): void
    {
        mt_srand($seed);
        self::$isbns = [];
    }

    public static function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    public static function float(float $min, float $max): float
    {
        return round($min + (mt_rand() / mt_getrandmax()) * ($max - $min), 2);
    }

    /** True with the given percentage chance (0–100). */
    public static function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    public static function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    public static function pickMany(array $items, int $count): array
    {
        $keys = (array) array_rand($items, max(1, min($count, count($items))));

        return array_map(fn ($key) => $items[$key], $keys);
    }

    public static function digits(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= mt_rand(0, 9);
        }

        return $out;
    }

    public static function letters(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= chr(mt_rand(65, 90));
        }

        return $out;
    }

    public static function phone(): string
    {
        return '01'.self::pick(['0', '1', '2', '5']).self::digits(8);
    }

    public static function address(array $cities): string
    {
        return mt_rand(1, 250).' '.self::pick(self::STREETS).', '.self::pick($cities);
    }

    /** A valid, unique ISBN-13 starting with 978. */
    public static function isbn13(): string
    {
        do {
            $body = '978'.self::digits(9);
            $sum = 0;
            foreach (str_split($body) as $i => $digit) {
                $sum += (int) $digit * ($i % 2 ? 3 : 1);
            }
            $isbn = $body.((10 - $sum % 10) % 10);
        } while (isset(self::$isbns[$isbn]));

        return self::$isbns[$isbn] = $isbn;
    }
}
