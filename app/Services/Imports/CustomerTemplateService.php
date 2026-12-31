<?php

namespace App\Services\Imports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerTemplateService
{
    public function download(string $format = 'xlsx'): BinaryFileResponse
    {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $headers = CustomerImportSchema::allKeys();
        $example = [
            'Budi Santoso',
            '081234567890',
            'Jl. Melati No. 10',
            'Rumah 20 Mbps',
            '10',
            '01',
            '05',
            'Perumahan Griya Asri',
            now()->toDateString(),
            'budi_ga',
            'Pelanggan contoh (hapus baris ini sebelum impor)',
        ];

        $tmpPath = storage_path("app/private/templates/template-pelanggan.{$format}");
        $dir = dirname($tmpPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($format === 'csv') {
            $writer = new CsvWriter;
            $writer->openToFile($tmpPath);
            $writer->addRow(Row::fromValues($headers));
            $writer->addRow(Row::fromValues($example));
            $writer->close();

            return response()->download($tmpPath, 'template-impor-pelanggan.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $headerStyle = (new Style)->setFontBold();
        $writer = new XlsxWriter;
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues($headers, $headerStyle));
        $writer->addRow(Row::fromValues($example));
        $writer->close();

        return response()->download($tmpPath, 'template-impor-pelanggan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
