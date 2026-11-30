<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;

final class Env
{
    /** Reads KEY=value lines from a .env file into the environment. Variables already set win. */
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            if (getenv(trim($k)) === false) {
                putenv(trim($k) . '=' . trim($v));
            }
        }
    }

    /** The key comes from OUSHODH_API_KEY only. OUSHODH_BASE_URL is optional. */
    public static function client(): Client
    {
        $base = getenv('OUSHODH_BASE_URL');

        return new Client(
            baseUrl: $base !== false && $base !== '' ? $base : Client::DEFAULT_BASE_URL,
            timeout: 10.0,
            maxRetries: 3,
        );
    }
}
