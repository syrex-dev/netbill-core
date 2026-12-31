<?php

namespace App\Filament\Pages;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDuplicateMode;
use App\Jobs\ProcessCustomerImportJob;
use App\Models\ImportBatch;
use App\Services\Imports\CustomerImportSchema;
use App\Services\Imports\SpreadsheetReaderService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class ImportCustomers extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.import-customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?string $navigationLabel = 'Impor Pelanggan';

    protected static ?string $title = 'Impor Pelanggan';

    protected static ?int $navigationSort = 2;

    /** @var int 1=Unggah, 2=Pemetaan Kolom, 3=Pratinjau & Konfirmasi */
    public int $step = 1;

    public mixed $uploadedFile = null;

    public ?string $storedFilePath = null;

    public ?string $originalFileName = null;

    /** @var list<string> */
    public array $headers = [];

    /** @var array<string, string|null> */
    public array $mapping = [];

    /** @var list<array<string, string>> */
    public array $previewRows = [];

    public int $detectedRows = 0;

    public string $duplicateMode = 'skip';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('customers.import') ?? false;
    }

    public function mount(): void
    {
        foreach (CustomerImportSchema::allKeys() as $key) {
            $this->mapping[$key] = null;
        }
    }

    public function proceedToMapping(SpreadsheetReaderService $reader): void
    {
        $this->validate([
            'uploadedFile' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'uploadedFile.required' => 'Silakan pilih file .xlsx atau .csv terlebih dahulu.',
            'uploadedFile.mimes' => 'Format file harus .xlsx atau .csv.',
            'uploadedFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $extension = strtolower($this->uploadedFile->getClientOriginalExtension() ?: 'xlsx');
            if (! in_array($extension, ['xlsx', 'csv', 'txt'], true)) {
                $extension = 'csv';
            }

            $originalName = $this->uploadedFile->getClientOriginalName();
            $storedName = now()->format('YmdHis').'-'.Str::random(10).'.'.$extension;
            $storedPath = $this->uploadedFile->storeAs('imports/uploads', $storedName, 'local');

            if (! $storedPath) {
                throw new \RuntimeException('Gagal menyimpan file impor.');
            }

            $absolutePath = Storage::disk('local')->path($storedPath);
            $headers = $reader->readHeaders($absolutePath);

            if ($headers === []) {
                Storage::disk('local')->delete($storedPath);
                Notification::make()
                    ->title('File kosong')
                    ->body('Baris header tidak ditemukan di dalam file.')
                    ->danger()
                    ->send();

                return;
            }

            $this->storedFilePath = $storedPath;
            $this->originalFileName = $originalName;
            $this->headers = $headers;
            $this->mapping = CustomerImportSchema::guessMapping($headers);
            $this->step = 2;
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal membaca file')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function proceedToPreview(SpreadsheetReaderService $reader): void
    {
        $missing = [];
        foreach (CustomerImportSchema::requiredKeys() as $requiredKey) {
            if (blank($this->mapping[$requiredKey] ?? null)) {
                $missing[] = CustomerImportSchema::fields()[$requiredKey]['label'];
            }
        }

        if ($missing !== []) {
            Notification::make()
                ->title('Pemetaan kolom wajib belum lengkap')
                ->body('Mohon petakan kolom: '.implode(', ', $missing).'.')
                ->warning()
                ->send();

            return;
        }

        if (! $this->storedFilePath || ! Storage::disk('local')->exists($this->storedFilePath)) {
            $this->resetWizard();
            Notification::make()
                ->title('File impor tidak ditemukan')
                ->body('Silakan unggah ulang file Anda.')
                ->danger()
                ->send();

            return;
        }

        $absolutePath = Storage::disk('local')->path($this->storedFilePath);
        $this->previewRows = $reader->readPreviewRows($absolutePath, 10);
        $this->detectedRows = $reader->countDataRows($absolutePath);
        $this->step = 3;
    }

    public function confirmImport(): void
    {
        if (! $this->storedFilePath || ! Storage::disk('local')->exists($this->storedFilePath)) {
            $this->resetWizard();

            return;
        }

        $mode = ImportDuplicateMode::tryFrom($this->duplicateMode) ?? ImportDuplicateMode::Skip;

        $batch = ImportBatch::query()->create([
            'type' => 'customers',
            'file_name' => $this->originalFileName ?? basename($this->storedFilePath),
            'file_path' => $this->storedFilePath,
            'duplicate_mode' => $mode,
            'status' => ImportBatchStatus::Pending,
            'mapping' => $this->mapping,
            'total' => $this->detectedRows,
            'user_id' => auth()->id(),
        ]);

        ProcessCustomerImportJob::dispatch($batch->id);

        Notification::make()
            ->title('Impor dimasukkan ke antrean')
            ->body("Batch #{$batch->id} ({$this->detectedRows} baris) sedang menunggu diproses worker antrean.")
            ->success()
            ->send();

        $this->resetWizard();
    }

    public function resetWizard(): void
    {
        $this->step = 1;
        $this->uploadedFile = null;
        $this->storedFilePath = null;
        $this->originalFileName = null;
        $this->headers = [];
        $this->previewRows = [];
        $this->detectedRows = 0;
        $this->duplicateMode = ImportDuplicateMode::Skip->value;

        foreach (CustomerImportSchema::allKeys() as $key) {
            $this->mapping[$key] = null;
        }
    }

    /**
     * @return array<string, array{label: string, required: bool, aliases: list<string>}>
     */
    #[Computed]
    public function schemaFields(): array
    {
        return CustomerImportSchema::fields();
    }

    /**
     * @return Collection<int, ImportBatch>
     */
    #[Computed]
    public function recentBatches(): Collection
    {
        return ImportBatch::query()
            ->with('user')
            ->where('type', 'customers')
            ->latest('id')
            ->limit(15)
            ->get();
    }

    #[Computed]
    public function hasActiveBatch(): bool
    {
        return ImportBatch::query()
            ->where('type', 'customers')
            ->whereIn('status', [ImportBatchStatus::Pending->value, ImportBatchStatus::Processing->value])
            ->exists();
    }
}
