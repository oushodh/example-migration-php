<?php

declare(strict_types=1);

namespace App\Tests;

final class Fixtures
{
    /** One medicine shaped like an API answer (invented values, for tests only). */
    public static function medicine(array $over = []): array
    {
        return $over + [
            'id' => 'MED-000001', 'uuid' => 'u-1', 'brand' => 'Napa', 'category' => null,
            'product_name' => 'Napa 500 mg Tablet', 'product_image' => null, 'images' => [],
            'unit' => 'Tablet', 'size' => null, 'price' => null, 'price_per' => null, 'price_source' => null,
            'unit_prices' => [],
            'prices' => ['currency' => 'BDT', 'unit' => null, 'sizes' => [], 'strip' => null, 'packs' => []],
            'description_en' => null, 'description_bn' => null,
            'dosage_form' => 'Tablet', 'strength' => '500 mg', 'generic_name' => 'Paracetamol',
            'manufacturer' => self::manufacturer('Beximco Pharmaceuticals Ltd.'), 'last_updated' => '2026-11-01T00:00:00Z',
            'dgda_listed' => true, 'medicine_type' => 'allopathic',
        ];
    }

    /** The manufacturer object, as the SDK's model reads it. */
    public static function manufacturer(string $name): array
    {
        return [
            'id' => 1, 'name' => $name, 'names' => [], 'dgda_listed' => true, 'about' => null,
            'medicines' => 1, 'updated_at' => '2026-11-01T00:00:00Z',
        ];
    }
}
