<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/** Reads a stock list and writes it again with the Oushodh uuid, a match status and any candidates. */
final class Migrator
{
    private const NEEDED = ['sku', 'brand', 'strength', 'form', 'manufacturer'];
    private const ADDED = ['oushodh_uuid', 'match_status', 'candidates'];

    public function __construct(private Matcher $matcher)
    {
    }

    /**
     * Rows already in $out are not searched again, unless you changed them in $in.
     *
     * @param (callable(int, int, array<string>, string): void)|null $progress row number, number of rows, row, status
     * @return array{matched: int, review: int, none: int}
     */
    public function run(string $in, string $out, ?callable $progress = null): array
    {
        [$head, $rows] = self::read($in);
        if ($missing = array_diff(self::NEEDED, $head)) {
            throw new InvalidArgumentException("$in has no column: " . implode(', ', $missing));
        }
        $outHead = [...$head, ...self::ADDED];
        $wanted = array_flip(array_map(self::key(...), $rows));
        $lines = array_intersect_key(self::done($out, $outHead), $wanted);

        // Each answer is added to the file at once, so a stop in the middle keeps it for the next run.
        self::save($out, $outHead, $lines);
        $fp = self::open($out, 'a');
        $counts = ['matched' => 0, 'review' => 0, 'none' => 0];
        foreach ($rows as $i => $row) {
            $key = self::key($row);
            if (!isset($lines[$key])) {
                $lines[$key] = $this->match($row);
                self::write($fp, $lines[$key]);
            }
            $status = $lines[$key]['match_status'];
            $counts[$status]++;
            if ($progress) {
                $progress($i + 1, count($rows), $row, $status);
            }
        }
        fclose($fp);

        // The added answers can be out of order: write all rows once more, in the order of $in.
        self::save($out, $outHead, array_map(fn(array $row) => $lines[self::key($row)], $rows));

        return $counts;
    }

    /**
     * @param array<string> $row
     * @return array<string>
     */
    private function match(array $row): array
    {
        $found = $this->matcher->fits($row);
        $status = count($found) === 1 ? 'matched' : ($found ? 'review' : 'none');

        return $row + [
            'oushodh_uuid' => $status === 'matched' ? $found[0] : '',
            'match_status' => $status,
            'candidates' => $status === 'review' ? implode(' ', $found) : '',
        ];
    }

    /** @param array<string> $row */
    private static function key(array $row): string
    {
        return implode("\0", array_diff_key($row, array_flip(self::ADDED)));
    }

    /**
     * The answers of an earlier run.
     *
     * @param list<string> $head
     * @return array<string, array<string>>
     */
    private static function done(string $out, array $head): array
    {
        if (!is_file($out)) {
            return [];
        }
        [$found, $rows] = self::read($out, skipBroken: true);
        if ($found !== $head) {
            throw new InvalidArgumentException("$out is another file, not a result for this stock list. Give another name for the output");
        }
        $done = [];
        foreach ($rows as $row) {
            if (in_array($row['match_status'], ['matched', 'review', 'none'], true)) {
                $done[self::key($row)] = $row;
            }
        }

        return $done;
    }

    /**
     * @param bool $skipBroken a stop can leave half a row at the end of the output
     * @return array{list<string>, list<array<string>>}
     */
    private static function read(string $file, bool $skipBroken = false): array
    {
        $fp = self::open($file, 'r');
        $head = array_map(strval(...), fgetcsv($fp, null, ',', '"', '') ?: []);
        if ($head) {
            $head[0] = preg_replace('/^\x{FEFF}/u', '', $head[0]) ?? $head[0]; // Excel puts this mark first
        }
        $rows = [];
        while (($cells = fgetcsv($fp, null, ',', '"', '')) !== false) {
            if ($cells === [null]) {
                continue;
            }
            if (count($cells) === count($head)) {
                $rows[] = array_combine($head, array_map(strval(...), $cells));
            } elseif (!$skipBroken) {
                throw new InvalidArgumentException(sprintf('%s: row %d has %d cells, the first line has %d', $file, count($rows) + 1, count($cells), count($head)));
            }
        }
        fclose($fp);

        return [$head, $rows];
    }

    /**
     * Writes a new file and then swaps it in, so $out is never half written.
     *
     * @param list<string> $head
     * @param array<array<string>> $lines
     */
    private static function save(string $out, array $head, array $lines): void
    {
        $fp = self::open("$out.part", 'w');
        foreach ([$head, ...array_values($lines)] as $line) {
            self::write($fp, $line);
        }
        fclose($fp);
        rename("$out.part", $out);
    }

    /** @return resource */
    private static function open(string $file, string $mode)
    {
        return @fopen($file, $mode) ?: throw new InvalidArgumentException("Cannot open $file");
    }

    /**
     * fputcsv quotes any field with a space; this quotes only where CSV needs it.
     *
     * @param resource $fp
     * @param array<string> $cells
     */
    private static function write($fp, array $cells): void
    {
        $line = array_map(
            fn(string $c) => preg_match('/[",\r\n]/', $c) ? '"' . str_replace('"', '""', $c) . '"' : $c,
            $cells,
        );
        fwrite($fp, implode(',', $line) . "\r\n");
    }
}
