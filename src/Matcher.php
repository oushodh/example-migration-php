<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;

/**
 * Finds the medicines that fit one row of a stock list.
 * A medicine fits when brand, strength, dosage form and maker all fit.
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
        return strtolower(preg_replace('/\s+/u', '', $s ?? ''));
    }

    private static function form(?string $s): string
    {
        $s = rtrim(self::squash($s), '.');

        return self::SHORT[$s] ?? $s;
    }

    /**
     * The uuids that fit. One is a match, several need a person, none is none.
     *
     * @param array<string, string> $row brand, strength, form and maker columns
     * @return list<string>
     */
    public function fits(array $row): array
    {
        $found = [];
        foreach ($this->client->search($row['brand'], limit: 50)->items as $m) {
            if (self::squash($m->brand) === self::squash($row['brand'])
                && self::squash($m->strength) === self::squash($row['strength'])
                && self::squash($m->dosageForm) === self::form($row['form'])
                && str_starts_with(self::squash($m->manufacturer), self::squash($row['maker']))) {
                $found[] = $m->uuid;
            }
        }

        return $found;
    }
}
