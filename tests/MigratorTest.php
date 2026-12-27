<?php

declare(strict_types=1);

namespace App\Tests;

use App\Matcher;
use App\Migrator;
use InvalidArgumentException;
use Oushodh\Exception\ServerException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MigratorTest extends TestCase
{
    private const HEAD = 'sku,brand,strength,form,manufacturer,price';
    private const IN = self::HEAD . "\n1,Napa,500 mg,Tab,Beximco,1.20\n2,Nope,1 mg,Tab,X,2\n";
    private const OUT = self::HEAD . ",oushodh_uuid,match_status,candidates\r\n"
        . "1,Napa,500 mg,Tab,Beximco,1.20,u-1,matched,\r\n2,Nope,1 mg,Tab,X,2,,none,\r\n";

    private string $dir;
    private FakeClient $client;
    private Migrator $migrator;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/oushodh-mig-' . uniqid();
        mkdir($this->dir);
        file_put_contents("$this->dir/in.csv", self::IN);
        $this->client = new FakeClient([Fixtures::medicine()]);
        $this->migrator = new Migrator(new Matcher($this->client));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob("$this->dir/*") ?: []);
        rmdir($this->dir);
    }

    /** @return array{matched: int, review: int, none: int} */
    private function match(): array
    {
        return $this->migrator->run("$this->dir/in.csv", "$this->dir/out.csv");
    }

    public function testRunWritesStatusesAndASecondRunSearchesNothing(): void
    {
        $this->assertSame(['matched' => 1, 'review' => 0, 'none' => 1], $this->match());
        $this->assertStringEqualsFile("$this->dir/out.csv", self::OUT);

        $this->match();
        $this->assertSame(2, $this->client->searches);
        $this->assertStringEqualsFile("$this->dir/out.csv", self::OUT);
    }

    public function testAfterAStopTheNextRunContinues(): void
    {
        $this->client->failAt = 2;
        try {
            $this->match();
            $this->fail('No error was thrown.');
        } catch (ServerException) {
            $this->assertStringContainsString('u-1,matched', (string) file_get_contents("$this->dir/out.csv"));
        }
        file_put_contents("$this->dir/out.csv", '2,No', FILE_APPEND); // half a row

        $this->match();
        $this->assertSame(3, $this->client->searches);
        $this->assertStringEqualsFile("$this->dir/out.csv", self::OUT);
    }

    public function testARowYouChangedIsSearchedAgain(): void
    {
        $this->match();
        file_put_contents("$this->dir/in.csv", str_replace('2,Nope,1 mg', '2,Napa,500 mg', str_replace(',X,', ',Beximco,', self::IN)));

        $this->assertSame(2, $this->match()['matched']);
        $this->assertSame(3, $this->client->searches);
    }

    public function testAFileFromExcelIsRead(): void
    {
        file_put_contents("$this->dir/in.csv", "\u{FEFF}" . str_replace("\n", "\r\n", self::IN));

        $this->assertSame(1, $this->match()['matched']);
    }

    #[DataProvider('badFiles')]
    public function testABadStockListIsRefusedBeforeAnySearch(string $csv, string $message): void
    {
        file_put_contents("$this->dir/in.csv", $csv);
        try {
            $this->match();
            $this->fail('No error was thrown.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame(0, $this->client->searches);
        $this->assertFileDoesNotExist("$this->dir/out.csv");
    }

    /** @return list<array{string, string}> */
    public static function badFiles(): array
    {
        return [
            ["sku,brand\n1,Napa\n", 'no column: strength, form, manufacturer'],
            ['', 'no column: sku'],
            [self::HEAD . "\n1,Napa\n", 'row 1 has 2 cells, the first line has 6'],
        ];
    }

    public function testItNeverWritesOverYourOwnFile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        try {
            $this->migrator->run("$this->dir/in.csv", "$this->dir/in.csv");
        } finally {
            $this->assertStringEqualsFile("$this->dir/in.csv", self::IN);
        }
    }

    public function testAMissingFileIsAClearError(): void
    {
        $this->expectExceptionMessage('Cannot open');
        $this->migrator->run("$this->dir/nope.csv", "$this->dir/out.csv");
    }
}
