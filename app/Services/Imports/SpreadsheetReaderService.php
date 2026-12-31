<?php

namespace App\Services\Imports;

use DateTimeInterface;
use Generator;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

class SpreadsheetReaderService
{
    /**
     * @return list<string>
     */
    public function readHeaders(string $absolutePath): array
    {
        $reader = $this->makeReader($absolutePath);
        $reader->open($absolutePath);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $values = $row->toArray();

                    return array_values(array_map(
                        fn (mixed $value): string => trim($this->cellToString($value)),
                        $values
                    ));
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return [];
    }

    /**
     * Ambil beberapa baris pertama sebagai array asosiatif (header => value) untuk pratinjau.
     *
     * @return list<array<string, string>>
     */
    public function readPreviewRows(string $absolutePath, int $limit = 10): array
    {
        $rows = [];
        foreach ($this->iterateRows($absolutePath) as $item) {
            $rows[] = $item['data'];
            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Hitung total baris data (tidak termasuk header dan baris kosong).
     */
    public function countDataRows(string $absolutePath): int
    {
        $count = 0;
        foreach ($this->iterateRows($absolutePath) as $_) {
            $count++;
        }

        return $count;
    }

    /**
     * Generator baris data ber-memori rendah: menghasilkan ['row_number' => int, 'data' => array<string, string>].
     *
     * @return Generator<int, array{row_number: int, data: array<string, string>}>
     */
    public function iterateRows(string $absolutePath): Generator
    {
        $reader = $this->makeReader($absolutePath);
        $reader->open($absolutePath);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $headers = null;
                $rowNumber = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $rawValues = array_map(
                        fn (mixed $value): string => $this->cellToString($value),
                        $row->toArray()
                    );

                    if ($headers === null) {
                        $headers = array_values(array_map('trim', $rawValues));

                        continue;
                    }

                    // Lewati baris yang seluruh selnya kosong
                    if ($this->isEmptyRow($rawValues)) {
                        continue;
                    }

                    $assoc = [];
                    foreach ($headers as $index => $header) {
                        if ($header === '') {
                            continue;
                        }
                        $assoc[$header] = trim($rawValues[$index] ?? '');
                    }

                    yield [
                        'row_number' => $rowNumber,
                        'data' => $assoc,
                    ];
                }

                break;
            }
        } finally {
            $reader->close();
        }
    }

    public function cellToString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value)) {
            // Hindari notasi ilmiah untuk nomor telepon/angka bulat dari Excel
            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return (string) $value;
        }

        return (string) $value;
    }

    /**
     * @param  list<string>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function makeReader(string $absolutePath): ReaderInterface
    {
        if (! is_file($absolutePath)) {
            throw new RuntimeException("File impor tidak ditemukan: {$absolutePath}");
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader($this->makeCsvOptions($absolutePath)),
            default => throw new RuntimeException("Format file .{$extension} tidak didukung. Gunakan .xlsx atau .csv."),
        };
    }

    private function makeCsvOptions(string $absolutePath): CsvOptions
    {
        $options = new CsvOptions;
        $firstLine = '';
        $handle = fopen($absolutePath, 'r');
        if ($handle !== false) {
            $firstLine = (string) fgets($handle);
            fclose($handle);
        }

        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');
        $options->FIELD_DELIMITER = $semicolons > $commas ? ';' : ',';

        return $options;
    }
}
