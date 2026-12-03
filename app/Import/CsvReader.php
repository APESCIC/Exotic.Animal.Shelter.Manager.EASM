<?php

namespace App\Import;

use InvalidArgumentException;

class CsvReader
{
    /**
     * @return array{headers: list<string>, rows: list<array<string, string>>}
     */
    public static function read(string $path, int $maxRows = 10000): array
    {
        if (! is_readable($path)) {
            throw new InvalidArgumentException('CSV file is not readable.');
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Could not open the CSV file.');
        }

        try {
            $headers = fgetcsv($handle, escape: '\\');
            if ($headers === false || $headers === [null] || $headers === []) {
                throw new InvalidArgumentException('The CSV file has no header row.');
            }

            $headers = array_map(static fn ($h): string => trim((string) $h), $headers);
            if ($headers === [] || $headers[0] === '') {
                throw new InvalidArgumentException('The CSV file has an empty header row.');
            }

            // Strip UTF-8 BOM from the first header when present.
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];

            $rows = [];
            $line = 1;
            while (($data = fgetcsv($handle, escape: '\\')) !== false) {
                $line++;
                if ($data === [null] || $data === false) {
                    continue;
                }

                if (count(array_filter($data, static fn ($v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $i => $header) {
                    $assoc[$header] = isset($data[$i]) ? trim((string) $data[$i]) : '';
                }
                $assoc['_line'] = (string) $line;
                $rows[] = $assoc;

                if (count($rows) >= $maxRows) {
                    break;
                }
            }

            return ['headers' => $headers, 'rows' => $rows];
        } finally {
            fclose($handle);
        }
    }
}
