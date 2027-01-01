<?php

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDuplicateMode;
use App\Enums\UserRole;
use App\Jobs\ProcessCustomerImportJob;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Package;
use App\Models\User;
use App\Services\Imports\CustomerImportProcessor;
use App\Services\Imports\CustomerImportSchema;
use App\Services\Imports\SpreadsheetReaderService;
use Database\Seeders\RolePermissionSeeder;
use App\Filament\Pages\ImportCustomers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

function createUserWithRole(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function makeCsvUpload(string $relativePath, array $headers, array $rows, string $delimiter = ','): string
{
    $lines = [implode($delimiter, $headers)];
    foreach ($rows as $row) {
        $lines[] = implode($delimiter, array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $row));
    }

    Storage::disk('local')->put($relativePath, implode("\n", $lines));

    return $relativePath;
}

function makeDefaultMapping(): array
{
    $mapping = [];
    foreach (CustomerImportSchema::allKeys() as $key) {
        $mapping[$key] = $key;
    }

    return $mapping;
}

test('column auto mapping detects common Indonesian and English aliases', function () {
    $mapping = CustomerImportSchema::guessMapping([
        'Nama Lengkap',
        'No WA',
        'Alamat',
        'Layanan',
        'Jatuh Tempo',
        'PPPoE',
    ]);

    expect($mapping['nama'])->toBe('Nama Lengkap')
        ->and($mapping['nomor_wa'])->toBe('No WA')
        ->and($mapping['alamat'])->toBe('Alamat')
        ->and($mapping['paket'])->toBe('Layanan')
        ->and($mapping['tanggal_jatuh_tempo'])->toBe('Jatuh Tempo')
        ->and($mapping['username_pppoe'])->toBe('PPPoE');
});

test('import and export pages enforce role permissions', function () {
    $owner = createUserWithRole(UserRole::Owner);
    $admin = createUserWithRole(UserRole::Admin);
    $collector = createUserWithRole(UserRole::Collector);
    $technician = createUserWithRole(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/import-customers')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/import-customers')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/import-customers')->assertForbidden();
    $this->actingAs($technician)->get('/admin/import-customers')->assertForbidden();

    $this->actingAs($owner)->get('/admin/export-data')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/export-data')->assertSuccessful();
});

test('template downloads work for xlsx and csv and are restricted to importers', function () {
    $admin = createUserWithRole(UserRole::Admin);
    $collector = createUserWithRole(UserRole::Collector);

    $this->actingAs($admin)
        ->get('/admin/downloads/customer-template/xlsx')
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($admin)
        ->get('/admin/downloads/customer-template/csv')
        ->assertSuccessful();

    $this->actingAs($collector)
        ->get('/admin/downloads/customer-template/xlsx')
        ->assertForbidden();
});

test('import processor handles valid rows, invalid rows, duplicates, and shared phone warnings', function () {
    $owner = createUserWithRole(UserRole::Owner);
    $package = Package::factory()->create(['name' => 'Rumah 20 Mbps']);

    $existing = Customer::factory()->create([
        'name' => 'Siti Aminah',
        'phone' => '081200001111',
        'pppoe_username' => 'siti_01',
        'package_id' => $package->id,
    ]);

    $headers = CustomerImportSchema::allKeys();
    $rows = [
        // 1. Valid baru (semicolon/comma, auto-create area)
        ['Andi Baru', '081234567890', 'Jl. Mawar 1', 'Rumah 20 Mbps', '10', '01', '02', 'Dusun Barat', '2026-12-01', 'andi_01', 'Catatan'],
        // 2. Duplikat via PPPoE -> dilewati pada mode skip
        ['Siti Lama', '081200001111', 'Jl. Melati', 'Rumah 20 Mbps', '15', '', '', '', '', 'siti_01', ''],
        // 3. Duplikat via WA + nama (beda kapital & spasi) -> dilewati
        ['  siti   aminah  ', '+62 812-0000-1111', 'Jl. Melati', 'Rumah 20 Mbps', '15', '', '', '', '', '', ''],
        // 4. Nomor WA sama pada NAMA BERBEDA -> tetap diimpor + peringatan
        ['Toko Siti', '081200001111', 'Jl. Raya 9', 'Rumah 20 Mbps', '20', '', '', '', '', 'toko_siti', ''],
        // 5. Gagal: paket tidak ditemukan
        ['Rudi Gagal', '081299998888', 'Jl. Anggrek', 'Paket Tidak Ada', '10', '', '', '', '', '', ''],
        // 6. Gagal: tanggal jatuh tempo tidak valid
        ['Lina Gagal', '081299997777', 'Jl. Kenanga', 'Rumah 20 Mbps', '40', '', '', '', '', '', ''],
    ];

    $path = makeCsvUpload('imports/uploads/test-mixed.csv', $headers, $rows);

    $batch = ImportBatch::query()->create([
        'type' => 'customers',
        'file_name' => 'test-mixed.csv',
        'file_path' => $path,
        'duplicate_mode' => ImportDuplicateMode::Skip,
        'status' => ImportBatchStatus::Pending,
        'mapping' => makeDefaultMapping(),
        'user_id' => $owner->id,
    ]);

    $result = app(CustomerImportProcessor::class)->process($batch);

    expect($result->status)->toBe(ImportBatchStatus::Completed)
        ->and($result->total)->toBe(6)
        ->and($result->success)->toBe(2)
        ->and($result->skipped)->toBe(2)
        ->and($result->failed)->toBe(2)
        ->and($result->warnings)->toBe(1)
        ->and($result->error_report_path)->not->toBeNull();

    expect(Storage::disk('local')->exists($result->error_report_path))->toBeTrue();

    // Pastikan area baru dibuat otomatis
    expect(Area::query()->where('name', 'Dusun Barat')->where('rt', '01')->where('rw', '02')->exists())->toBeTrue();

    // Pastikan pelanggan valid tersimpan dengan nomor WA ternormalisasi
    $andi = Customer::query()->where('pppoe_username', 'andi_01')->first();
    expect($andi)->not->toBeNull()
        ->and($andi->phone)->toBe('6281234567890');

    // Pastikan laporan baris gagal berisi tepat 2 baris + kolom alasan_gagal
    $errorRows = app(SpreadsheetReaderService::class)
        ->readPreviewRows(Storage::disk('local')->path($result->error_report_path), 10);
    expect($errorRows)->toHaveCount(2)
        ->and($errorRows[0]['alasan_gagal'])->toContain('tidak ditemukan')
        ->and($errorRows[1]['alasan_gagal'])->toContain('1 sampai 31');

    // Unduh laporan error melalui route terautentikasi
    $this->actingAs($owner)
        ->get(route('admin.downloads.import-errors', $result))
        ->assertSuccessful();
});

test('import processor updates duplicates when duplicate mode is update', function () {
    $owner = createUserWithRole(UserRole::Owner);
    $pkgOld = Package::factory()->create(['name' => 'Hemat 10 Mbps']);
    $pkgNew = Package::factory()->create(['name' => 'Rumah 20 Mbps']);

    $existing = Customer::factory()->create([
        'name' => 'Dodi Awal',
        'phone' => '081255550000',
        'address' => 'Alamat Lama',
        'package_id' => $pkgOld->id,
        'pppoe_username' => 'dodi_01',
        'due_day' => 5,
    ]);

    $path = makeCsvUpload(
        'imports/uploads/test-update.csv',
        CustomerImportSchema::allKeys(),
        [
            ['Dodi Baru', '081255550000', 'Alamat Baru', 'Rumah 20 Mbps', '12', '', '', '', '', 'dodi_01', 'Sudah upgrade'],
        ]
    );

    $batch = ImportBatch::query()->create([
        'type' => 'customers',
        'file_name' => 'test-update.csv',
        'file_path' => $path,
        'duplicate_mode' => ImportDuplicateMode::Update,
        'status' => ImportBatchStatus::Pending,
        'mapping' => makeDefaultMapping(),
        'user_id' => $owner->id,
    ]);

    $result = app(CustomerImportProcessor::class)->process($batch);

    expect($result->updated)->toBe(1)
        ->and($result->success)->toBe(0)
        ->and($result->failed)->toBe(0);

    $existing->refresh();
    expect($existing->name)->toBe('Dodi Baru')
        ->and($existing->address)->toBe('Alamat Baru')
        ->and($existing->package_id)->toBe($pkgNew->id)
        ->and($existing->due_day)->toBe(12)
        ->and($existing->notes)->toBe('Sudah upgrade');
});

test('importing 500 rows via queued job completes accurately and reports invalid rows', function () {
    $owner = createUserWithRole(UserRole::Owner);
    $package = Package::factory()->create(['name' => 'Keluarga 50 Mbps']);

    $relativePath = 'imports/uploads/batch-500.xlsx';
    $absolutePath = Storage::disk('local')->path($relativePath);
    $dir = dirname($absolutePath);
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $writer = new XlsxWriter;
    $writer->openToFile($absolutePath);
    $writer->addRow(Row::fromValues(CustomerImportSchema::allKeys()));

    for ($i = 1; $i <= 500; $i++) {
        $isInvalid = ($i % 50 === 0); // 10 baris salah
        $writer->addRow(Row::fromValues([
            "Pelanggan {$i}",
            '0812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
            "Jl. Nusantara No. {$i}",
            $isInvalid ? 'Paket Ngawur' : 'Keluarga 50 Mbps',
            (string) (($i % 28) + 1),
            '01',
            '01',
            'Wilayah Massal',
            '2026-12-01',
            "bulk_user_{$i}",
            '',
        ]));
    }
    $writer->close();

    $batch = ImportBatch::query()->create([
        'type' => 'customers',
        'file_name' => 'batch-500.xlsx',
        'file_path' => $relativePath,
        'duplicate_mode' => ImportDuplicateMode::Skip,
        'status' => ImportBatchStatus::Pending,
        'mapping' => makeDefaultMapping(),
        'user_id' => $owner->id,
    ]);

    Queue::fake();
    ProcessCustomerImportJob::dispatch($batch->id);
    Queue::assertPushed(ProcessCustomerImportJob::class);

    // Jalankan job secara sinkron di test untuk memverifikasi hasil akhir 500 baris
    $job = new ProcessCustomerImportJob($batch->id);
    $job->handle(app(CustomerImportProcessor::class));

    $batch->refresh();
    expect($batch->status)->toBe(ImportBatchStatus::Completed)
        ->and($batch->total)->toBe(500)
        ->and($batch->success)->toBe(490)
        ->and($batch->failed)->toBe(10)
        ->and($batch->error_report_path)->not->toBeNull()
        ->and(Customer::query()->count())->toBe(490);
});

test('export customers respects collector area scope and downloads valid xlsx', function () {
    $areaA = Area::factory()->create(['name' => 'Area A']);
    $areaB = Area::factory()->create(['name' => 'Area B']);
    $package = Package::factory()->create();

    Customer::factory()->create(['name' => 'Milik Area A', 'area_id' => $areaA->id, 'package_id' => $package->id]);
    Customer::factory()->create(['name' => 'Milik Area B', 'area_id' => $areaB->id, 'package_id' => $package->id]);

    $collector = createUserWithRole(UserRole::Collector);
    $collector->assignedAreas()->attach($areaA);

    $response = $this->actingAs($collector)
        ->get('/admin/downloads/export-customers')
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $exportedPath = $response->getFile()->getPathname();
    $rows = app(SpreadsheetReaderService::class)->readPreviewRows($exportedPath, 10);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['Nama'])->toBe('Milik Area A');
});

test('import customers page renders responsive stepper, column chips, and zero-scroll mobile batch cards', function () {
    $owner = createUserWithRole(UserRole::Owner);
    ImportBatch::query()->create([
        'type' => 'customers',
        'file_name' => 'pelanggan-rt01.xlsx',
        'file_path' => 'imports/uploads/pelanggan-rt01.xlsx',
        'duplicate_mode' => ImportDuplicateMode::Skip,
        'status' => ImportBatchStatus::Completed,
        'mapping' => makeDefaultMapping(),
        'total' => 20,
        'success' => 18,
        'failed' => 2,
        'user_id' => $owner->id,
    ]);

    Livewire::actingAs($owner)
        ->test(ImportCustomers::class)
        ->assertSee('Impor Data Pelanggan')
        ->assertSee('Kolom Wajib (5)')
        ->assertSee('Kolom Opsional (6)')
        ->assertSee('pelanggan-rt01.xlsx')
        ->assertSee('tc-imp-batch-card')
        ->assertSee('tc-imp-stat-grid');
});
