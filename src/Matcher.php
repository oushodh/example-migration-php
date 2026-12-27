<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;

/**
 * Finds the medicines that fit one row of a stock list.
 * A medicine fits when brand, strength, dosage form and manufacturer all fit.
 */
final class Matcher
{
    /** Your own short forms, expanded before comparing. */
    private const SHORT = [
        'tab' => 'tablet', 'cap' => 'capsule', 'syp' => 'syrup', 'inj' => 'injection', 'susp' => 'suspension',
    ];

    public function __construct(private Client $client)
    {
    }

    /** Spaces and case removed. */
    public static function squash(?string $s): string
    {
        return strtolower((string) preg_replace('/\s+/u', '', $s ?? ''));
    }

    private static function form(?string $s): string
    {
        $s = rtrim(self::squash($s), '.');

        return self::SHORT[$s] ?? $s;
    }

    /**
     * The uuids that fit. One is a match, several need a person, none is none.
     *
     * @param array<string> $row brand, strength, form and manufacturer columns
     * @return list<string>
     */
    public function fits(array $row): array
    {
        $found = [];
        $brand = self::squash($row['brand']);
        if (strlen($brand) < 2) { // too short to search for
            return [];
        }
        $offset = 0;
        // The API lists the exact brand first, 10 rows a page: read on only while the last row still has it.
        do {
            $page = $this->client->search($row['brand'], limit: 10, offset: $offset);
            $last = null;
            foreach ($page->items as $m) {
                $last = self::squash($m->brand);
                if ($last === $brand
                    && self::squash($m->strength) === self::squash($row['strength'])
                    && self::squash($m->dosageForm) === self::form($row['form'])
                    && str_starts_with(self::squash($m->manufacturer?->name), self::squash($row['manufacturer']))) {
                    $found[] = $m->uuid;
                }
            }
            $offset += count($page->items);
        } while ($offset < $page->total && $last === $brand);

        return $found;
    }
}
