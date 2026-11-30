<?php

declare(strict_types=1);

namespace App;

/** Reads a stock list and writes it again with the Oushodh uuid, a match status and any candidates. */
final class Migrator
{
    public function __construct(private Matcher $matcher)
    {
    }

    /** Rows already in $out (by sku) are copied without a new search. */
    public function run(string $in, string $out): void
    {
        $rows = self::read($in);
        $done = is_file($out) ? array_column(self::read($out), null, 'sku') : [];

        $fields = array_keys($rows[0] ?? []);
        $fp = fopen($out, 'w');
        self::write($fp, [...$fields, 'oushodh_uuid', 'match_status', 'candidates']);

        foreach ($rows as $row) {
            if (isset($done[$row['sku']])) {
                self::write($fp, array_values($done[$row['sku']]));
                continue;
            }
            $found = $this->matcher->fits($row);
            $status = count($found) === 1 ? 'matched' : ($found ? 'review' : 'none');
            self::write($fp, [
                ...array_values($row),
                $status === 'matched' ? $found[0] : '',
                $status,
                $status === 'review' ? implode(' ', $found) : '',
            ]);
            fflush($fp);
        }
        fclose($fp);
    }

    /** @return list<array<string, string>> */
    private static function read(string $file): array
    {
        $fp = fopen($file, 'r');
        $head = fgetcsv($fp, null, ',', '"', '');
        $rows = [];
        while (($r = fgetcsv($fp, null, ',', '"', '')) !== false) {
            if ($r !== [null]) {
                $rows[] = array_combine($head, $r);
            }
        }
        fclose($fp);

        return $rows;
    }

    /** fputcsv quotes any field with a space; this quotes only where CSV needs it. */
    private static function write($fp, array $cells): void
    {
        $line = array_map(
            fn($c) => preg_match('/[",\r\n]/', (string) $c) ? '"' . str_replace('"', '""', $c) . '"' : (string) $c,
            $cells,
        );
        fwrite($fp, implode(',', $line) . "\r\n");
    }
}
