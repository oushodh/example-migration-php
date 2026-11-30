<?php

declare(strict_types=1);

namespace App\Tests;

use App\Matcher;
use App\Migrator;
use Oushodh\Client;
use Oushodh\Model\SearchResult;
use PHPUnit\Framework\TestCase;

/** A client that answers from a list and never touches the network. */
final class FakeClient extends Client
{
    public int $searches = 0;

    /** @param list<array<string, mixed>> $items */
    public function __construct(private array $items)
    {
        parent::__construct('test-key');
    }

    public function search(string $q, ?int $limit = null): SearchResult
    {
        $this->searches++;

        return new SearchResult(['items' => $this->items, 'total' => count($this->items)]);
    }
}

final class MatcherTest extends TestCase
{
    private static function med(string $uuid, string $brand, string $form = 'Tablet', string $maker = 'Beximco Pharmaceuticals Ltd.'): array
    {
        return Fixtures::medicine([
            'uuid' => $uuid, 'brand' => $brand, 'product_name' => $brand,
            'dosage_form' => $form, 'manufacturer' => $maker,
        ]);
    }

    private const ROW = ['sku' => '1', 'brand' => 'Napa', 'strength' => '500mg', 'form' => 'Tab', 'maker' => 'Beximco', 'price' => '1'];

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

    public function testNoFitIsNone(): void
    {
        $m = new Matcher(new FakeClient([self::med('a', 'Napa', 'Tablet (Extended Release)'), self::med('b', 'Napa', 'Tablet', 'The ACME Laboratories Ltd.')]));
        $this->assertSame([], $m->fits(self::ROW));
    }

    public function testRunWritesStatusesAndResumes(): void
    {
        $dir = sys_get_temp_dir() . '/oushodh-mig-' . uniqid();
        mkdir($dir);
        file_put_contents("$dir/in.csv", "sku,brand,strength,form,maker,price\n1,Napa,500 mg,Tab,Beximco,1.20\n2,Nope,1 mg,Tab,X,2\n");
        $client = new FakeClient([self::med('a', 'Napa')]);
        $migrator = new Migrator(new Matcher($client));

        $migrator->run("$dir/in.csv", "$dir/out.csv");
        $this->assertSame(
            "sku,brand,strength,form,maker,price,oushodh_uuid,match_status,candidates\r\n"
            . "1,Napa,500 mg,Tab,Beximco,1.20,a,matched,\r\n2,Nope,1 mg,Tab,X,2,,none,\r\n",
            file_get_contents("$dir/out.csv"),
        );
        $this->assertSame(2, $client->searches);

        $migrator->run("$dir/in.csv", "$dir/out.csv"); // second run: both rows already there
        $this->assertSame(2, $client->searches);
    }
}
