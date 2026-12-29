<?php

namespace App\Support;

use InvalidArgumentException;

/** Reads a CSV with a heading row, as saved from Excel or Google Sheets, into rows keyed by heading. */
class FamilyCsv
{
    /** @return array<int, array<string, string>> Rows keyed by their line in the sheet. */
    public static function read(string $path, array $required): array
    {
        $file = is_file($path) ? fopen($path, 'r') : false;

        if (! $file) {
            throw new InvalidArgumentException("The file {$path} could not be opened.");
        }

        $first = fgets($file) ?: '';
        $first = preg_replace('/^\x{FEFF}/u', '', $first);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $head = array_map(fn ($cell) => strtolower(trim((string) $cell)), str_getcsv($first, $separator, '"', ''));

        if ($missing = array_diff($required, $head)) {
            throw new InvalidArgumentException('Missing columns: '.implode(', ', $missing).'.');
        }

        for ($rows = [], $line = 2; ($cells = fgetcsv($file, null, $separator, '"', '')) !== false; $line++) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $cells);

            if (implode('', $cells) !== '') {
                $rows[$line] = array_combine($head, array_slice(array_pad($cells, count($head), ''), 0, count($head)));
            }
        }

        fclose($file);

        return $rows;
    }
}
