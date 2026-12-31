<?php

namespace App\Services\Imports;

use App\Enums\CustomerStatus;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportDuplicateMode;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Package;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class CustomerImportProcessor
{
    public function __construct(
        private readonly SpreadsheetReaderService $reader,
    ) {}

    public function process(ImportBatch $batch): ImportBatch
    {
        $batch->update([
            'status' => ImportBatchStatus::Processing,
            'started_at' => now(),
        ]);

        try {
            $disk = Storage::disk('local');
            if (! $batch->file_path || ! $disk->exists($batch->file_path)) {
                throw new \RuntimeException('File sumber impor tidak ditemukan di penyimpanan.');
            }

            $absolutePath = $disk->path($batch->file_path);
            /** @var array<string, string|null> $mapping */
            $mapping = $batch->mapping ?? [];
            $duplicateMode = $batch->duplicate_mode ?? ImportDuplicateMode::Skip;

            // Cache lookup agar impor 500–10.000 baris sangat cepat tanpa N+1 query
            /** @var array<string, Package> $packageMap */
            $packageMap = [];
            foreach (Package::query()->get() as $package) {
                $packageMap[mb_strtolower(trim($package->name))] = $package;
            }

            /** @var array<string, Area> $areaFullMap */
            $areaFullMap = [];
            /** @var array<string, Area> $areaNameMap */
            $areaNameMap = [];
            foreach (Area::query()->get() as $area) {
                $nameKey = mb_strtolower(trim($area->name));
                $fullKey = $this->areaKey($area->name, $area->rt, $area->rw);
                $areaFullMap[$fullKey] = $area;
                $areaNameMap[$nameKey] ??= $area;
            }

            /** @var array<string, int> $pppoeIndex */
            $pppoeIndex = [];
            /** @var array<string, int> $phoneNameIndex */
            $phoneNameIndex = [];
            /** @var array<string, list<string>> $phoneNamesIndex */
            $phoneNamesIndex = [];

            Customer::query()
                ->select(['id', 'name', 'phone', 'pppoe_username'])
                ->chunkById(500, function ($customers) use (&$pppoeIndex, &$phoneNameIndex, &$phoneNamesIndex): void {
                    foreach ($customers as $c) {
                        $normName = $this->normalizeText($c->name);
                        $normPhone = PhoneNormalizer::normalize($c->phone);

                        if (filled($c->pppoe_username)) {
                            $pppoeIndex[mb_strtolower(trim((string) $c->pppoe_username))] = $c->id;
                        }

                        if ($normPhone !== '' && $normName !== '') {
                            $phoneNameIndex["{$normPhone}|{$normName}"] = $c->id;
                            $phoneNamesIndex[$normPhone][] = $c->name;
                        }
                    }
                });

            $total = 0;
            $success = 0;
            $updated = 0;
            $skipped = 0;
            $failed = 0;
            $warnings = 0;
            /** @var list<string> $warningMessages */
            $warningMessages = [];
            /** @var list<array<int, string>> $errorRows */
            $errorRows = [];

            foreach ($this->reader->iterateRows($absolutePath) as $entry) {
                $total++;
                $rowNumber = $entry['row_number'];
                $raw = $entry['data'];

                $row = $this->extractMappedRow($raw, $mapping);
                $errors = [];

                $name = trim($row['nama']);
                $phone = PhoneNormalizer::normalize($row['nomor_wa']);
                $address = trim($row['alamat']);
                $packageName = trim($row['paket']);
                $dueDayRaw = trim($row['tanggal_jatuh_tempo']);
                $rt = $this->nullableTrim($row['rt']);
                $rw = $this->nullableTrim($row['rw']);
                $areaName = $this->nullableTrim($row['wilayah']);
                $installedAtRaw = $this->nullableTrim($row['tanggal_pasang']);
                $pppoe = $this->nullableTrim($row['username_pppoe']);
                $notes = $this->nullableTrim($row['catatan']);

                if ($name === '') {
                    $errors[] = 'Nama wajib diisi.';
                }

                if ($phone === '' || ! preg_match('/^62\d{8,15}$/', $phone)) {
                    $errors[] = 'Nomor WA tidak valid (harus format 08... atau 628...).';
                }

                if ($address === '') {
                    $errors[] = 'Alamat wajib diisi.';
                }

                $package = $packageName !== '' ? ($packageMap[mb_strtolower($packageName)] ?? null) : null;
                if (! $package) {
                    $errors[] = $packageName === ''
                        ? 'Paket wajib diisi.'
                        : "Paket '{$packageName}' tidak ditemukan.";
                }

                $dueDay = $this->parseDueDay($dueDayRaw);
                if ($dueDay === null) {
                    $errors[] = 'Tanggal jatuh tempo harus angka bulat 1 sampai 31.';
                }

                $installedAt = null;
                if ($installedAtRaw !== null) {
                    $installedAt = $this->parseDate($installedAtRaw);
                    if ($installedAt === null) {
                        $errors[] = "Format tanggal pasang '{$installedAtRaw}' tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).";
                    }
                }

                if ($errors !== []) {
                    $failed++;
                    $errorRows[] = $this->formatErrorRow($rowNumber, $row, implode(' ', $errors));

                    continue;
                }

                // Tentukan wilayah jika kolom wilayah/rt/rw diisi
                $areaId = null;
                if ($areaName !== null) {
                    $fullKey = $this->areaKey($areaName, $rt, $rw);
                    $nameKey = mb_strtolower($areaName);
                    $area = $areaFullMap[$fullKey] ?? ($rt === null && $rw === null ? ($areaNameMap[$nameKey] ?? null) : null);

                    if (! $area) {
                        $area = Area::query()->create([
                            'name' => $areaName,
                            'rt' => $rt,
                            'rw' => $rw,
                        ]);
                        $areaFullMap[$fullKey] = $area;
                        $areaNameMap[$nameKey] ??= $area;
                    }

                    $areaId = $area->id;
                }

                // Deteksi duplikat: username_pppoe atau gabungan nomor_wa + nama
                $normName = $this->normalizeText($name);
                $pppoeKey = $pppoe !== null ? mb_strtolower($pppoe) : null;
                $phoneNameKey = "{$phone}|{$normName}";

                $duplicateId = null;
                if ($pppoeKey !== null && isset($pppoeIndex[$pppoeKey])) {
                    $duplicateId = $pppoeIndex[$pppoeKey];
                } elseif (isset($phoneNameIndex[$phoneNameKey])) {
                    $duplicateId = $phoneNameIndex[$phoneNameKey];
                }

                // Peringatan (bukan gagal): nomor WA sama pada nama berbeda
                if (isset($phoneNamesIndex[$phone])) {
                    $otherNames = array_filter(
                        array_unique($phoneNamesIndex[$phone]),
                        fn (string $existingName): bool => $this->normalizeText($existingName) !== $normName
                    );
                    if ($otherNames !== [] && $duplicateId === null) {
                        $warnings++;
                        if (count($warningMessages) < 50) {
                            $warningMessages[] = "Baris {$rowNumber}: Nomor WA {$phone} milik '{$name}' juga terdaftar atas nama ".implode(', ', $otherNames).'.';
                        }
                    }
                }

                if ($duplicateId !== null) {
                    if ($duplicateMode === ImportDuplicateMode::Skip) {
                        $skipped++;

                        continue;
                    }

                    $customer = Customer::query()->find($duplicateId);
                    if ($customer) {
                        // Cek tabrakan username PPPoE jika memperbarui ke username milik pelanggan lain
                        if ($pppoeKey !== null && isset($pppoeIndex[$pppoeKey]) && $pppoeIndex[$pppoeKey] !== $customer->id) {
                            $failed++;
                            $errorRows[] = $this->formatErrorRow($rowNumber, $row, "Username PPPoE '{$pppoe}' sudah dipakai pelanggan lain.");

                            continue;
                        }

                        $oldPppoeKey = filled($customer->pppoe_username) ? mb_strtolower(trim((string) $customer->pppoe_username)) : null;

                        $customer->update([
                            'name' => $name,
                            'phone' => $phone,
                            'address' => $address,
                            'area_id' => $areaId ?? $customer->area_id,
                            'package_id' => $package->id,
                            'due_day' => $dueDay,
                            'installed_at' => $installedAt ?? $customer->installed_at,
                            'pppoe_username' => $pppoe ?? $customer->pppoe_username,
                            'notes' => $notes ?? $customer->notes,
                        ]);

                        if ($oldPppoeKey && $oldPppoeKey !== $pppoeKey) {
                            unset($pppoeIndex[$oldPppoeKey]);
                        }
                        if ($pppoeKey !== null) {
                            $pppoeIndex[$pppoeKey] = $customer->id;
                        }
                        $phoneNameIndex[$phoneNameKey] = $customer->id;
                        $phoneNamesIndex[$phone][] = $name;

                        $updated++;

                        continue;
                    }
                }

                $customer = Customer::query()->create([
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $address,
                    'area_id' => $areaId,
                    'package_id' => $package->id,
                    'due_day' => $dueDay,
                    'status' => CustomerStatus::Active,
                    'installed_at' => $installedAt,
                    'pppoe_username' => $pppoe,
                    'notes' => $notes,
                ]);

                if ($pppoeKey !== null) {
                    $pppoeIndex[$pppoeKey] = $customer->id;
                }
                $phoneNameIndex[$phoneNameKey] = $customer->id;
                $phoneNamesIndex[$phone][] = $name;

                $success++;
            }

            $errorReportPath = null;
            if ($errorRows !== []) {
                $errorReportPath = $this->writeErrorReport($batch, $errorRows);
            }

            $batch->update([
                'status' => ImportBatchStatus::Completed,
                'total' => $total,
                'success' => $success,
                'updated' => $updated,
                'skipped' => $skipped,
                'failed' => $failed,
                'warnings' => $warnings,
                'error_report_path' => $errorReportPath,
                'summary' => [
                    'warnings' => $warningMessages,
                    'warnings_truncated' => $warnings > count($warningMessages),
                ],
                'finished_at' => now(),
            ]);

            return $batch->fresh();
        } catch (Throwable $e) {
            $batch->update([
                'status' => ImportBatchStatus::Failed,
                'summary' => [
                    'fatal_error' => $e->getMessage(),
                ],
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * @param  array<string, string>  $raw
     * @param  array<string, string|null>  $mapping
     * @return array<string, string>
     */
    private function extractMappedRow(array $raw, array $mapping): array
    {
        $result = [];
        foreach (CustomerImportSchema::allKeys() as $key) {
            $sourceHeader = $mapping[$key] ?? null;
            $result[$key] = ($sourceHeader !== null && $sourceHeader !== '')
                ? (string) ($raw[$sourceHeader] ?? '')
                : '';
        }

        return $result;
    }

    private function parseDueDay(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        // Dukung input angka bulat atau tanggal (ambil harinya saja)
        if (preg_match('/^\d{1,2}$/', $value)) {
            $day = (int) $value;

            return ($day >= 1 && $day <= 31) ? $day : null;
        }

        $parsed = $this->parseDate($value);
        if ($parsed !== null) {
            return (int) CarbonImmutable::parse($parsed)->day;
        }

        return null;
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $dt = CarbonImmutable::createFromFormat($format, $value);
                if ($dt !== false && $dt->format($format) === $value) {
                    return $dt->toDateString();
                }
            } catch (Throwable) {
                // Coba format berikutnya
            }
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private function formatErrorRow(int $rowNumber, array $row, string $reason): array
    {
        $values = [(string) $rowNumber];
        foreach (CustomerImportSchema::allKeys() as $key) {
            $values[] = $row[$key] ?? '';
        }
        $values[] = $reason;

        return $values;
    }

    /**
     * @param  list<list<string>>  $errorRows
     */
    private function writeErrorReport(ImportBatch $batch, array $errorRows): string
    {
        $relativePath = "imports/errors/batch-{$batch->id}-errors.xlsx";
        $absolutePath = Storage::disk('local')->path($relativePath);
        $dir = dirname($absolutePath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $headers = array_merge(['baris'], CustomerImportSchema::allKeys(), ['alasan_gagal']);
        $headerStyle = (new Style)->setFontBold();

        $writer = new XlsxWriter;
        $writer->openToFile($absolutePath);
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($errorRows as $errorRow) {
            $writer->addRow(Row::fromValues($errorRow));
        }

        $writer->close();

        return $relativePath;
    }

    private function areaKey(string $name, ?string $rt, ?string $rw): string
    {
        return mb_strtolower(trim($name)).'|'.trim((string) $rt).'|'.trim((string) $rw);
    }

    private function normalizeText(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
