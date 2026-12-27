<?php

declare(strict_types=1);

namespace App\Tests;

use Oushodh\Client;
use Oushodh\Exception\ServerException;
use Oushodh\MedicineType;
use Oushodh\Model\SearchResult;

/** A client that answers from a list and never touches the network. */
final class FakeClient extends Client
{
    public int $searches = 0;
    /** The search that fails, counted from 1. */
    public int $failAt = 0;

    /** @param list<array<string, mixed>> $items */
    public function __construct(private array $items)
    {
        parent::__construct('test-key');
    }

    public function search(string $q, ?int $limit = null, ?int $offset = null, ?string $form = null, ?int $manufacturer = null, MedicineType|string|null $type = null, ?bool $dgdaListed = null): SearchResult
    {
        if (++$this->searches === $this->failAt) {
            throw new ServerException('down', 500);
        }

        return new SearchResult(['items' => array_slice($this->items, (int) $offset, min($limit ?? 10, 10)), 'total' => count($this->items)]);
    }
}
