<?php

declare(strict_types=1);

namespace App\Tests;

use App\Matcher;
use PHPUnit\Framework\TestCase;

final class MatcherTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function med(string $uuid, string $brand, string $form = 'Tablet', string $maker = 'Beximco Pharmaceuticals Ltd.'): array
    {
        return Fixtures::medicine([
            'uuid' => $uuid, 'brand' => $brand, 'product_name' => $brand,
            'dosage_form' => $form, 'manufacturer' => Fixtures::manufacturer($maker),
        ]);
    }

    private const ROW = ['sku' => '1', 'brand' => 'Napa', 'strength' => '500mg', 'form' => 'Tab', 'manufacturer' => 'Beximco', 'price' => '1'];

    public function testOneFitIsMatchedAndShortFormExpands(): void
    {
        $m = new Matcher(new FakeClient([self::med('a', 'Napa'), self::med('b', 'Napa', 'Syrup'), self::med('c', 'Napa Extra')]));
        $this->assertSame(['a'], $m->fits(self::ROW));
    }

    public function testSeveralFitsGoToReview(): void
    {
        $m = new Matcher(new FakeClient([self::med('a', 'Napa'), self::med('b', 'NAPA')]));
        $this->assertSame(['a', 'b'], $m->fits(self::ROW));
    }

    public function testAFitPastTheFirstTenRowsIsFoundAndPagingStopsAfterTheBrand(): void
    {
        $client = new FakeClient([
            ...array_fill(0, 11, self::med('s', 'Napa', 'Syrup')),
            self::med('late', 'Napa'),
            ...array_fill(0, 30, self::med('x', 'Napa Extra')),
        ]);
        $this->assertSame(['late'], (new Matcher($client))->fits(self::ROW));
        $this->assertSame(2, $client->searches);
    }

    public function testNoFitIsNone(): void
    {
        $m = new Matcher(new FakeClient([self::med('a', 'Napa', 'Tablet (Extended Release)'), self::med('b', 'Napa', 'Tablet', 'The ACME Laboratories Ltd.')]));
        $this->assertSame([], $m->fits(self::ROW));
    }

    public function testAnEmptyBrandIsNotSearched(): void
    {
        $client = new FakeClient([]);
        $this->assertSame([], (new Matcher($client))->fits(['brand' => ' '] + self::ROW));
        $this->assertSame(0, $client->searches);
    }
}
