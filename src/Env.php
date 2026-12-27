<?php

declare(strict_types=1);

namespace App;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Oushodh\Client;
use Psr\Http\Message\ResponseInterface;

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

    /** The key comes from OUSHODH_API_KEY only. Nobody waits for a page here, so the SDK may wait as long as Retry-After says. */
    public static function client(): ?Client
    {
        $key = getenv('OUSHODH_API_KEY');
        if (!$key) {
            return null;
        }
        $stack = HandlerStack::create();
        $stack->push(Middleware::mapResponse(self::log(...)));

        return new Client($key, getenv('OUSHODH_BASE_URL') ?: Client::DEFAULT_BASE_URL, timeout: 8.0, maxRetries: 2, http: new GuzzleClient(['handler' => $stack]));
    }

    /** The SDK's errors do not carry X-Request-Id, which support asks for. */
    private static function log(ResponseInterface $response): ResponseInterface
    {
        if ($response->getStatusCode() >= 400) {
            fprintf(
                STDERR,
                "Oushodh: status %d, code %s, request %s\n",
                $response->getStatusCode(),
                json_decode((string) $response->getBody(), true)['error']['code'] ?? 'none',
                $response->getHeaderLine('X-Request-Id') ?: 'none',
            );
        }

        return $response;
    }
}
