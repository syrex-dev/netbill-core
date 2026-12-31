<?php

namespace App\Filament\Pages;

use App\Enums\CustomerStatus;
use App\Enums\MessageType;
use App\Models\Area;
use App\Models\Customer;
use App\Models\MessageTemplate;
use App\Services\WhatsApp\WhatsAppMessageService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use UnitEnum;

class SendBroadcast extends Page
{
    protected string $view = 'filament.pages.send-broadcast';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?string $navigationLabel = 'Kirim Massal';

    protected static ?string $title = 'Kirim Pesan Massal (dengan Pratinjau)';

    protected static ?int $navigationSort = 2;

    public string $areaId = '';

    public string $status = 'active';

    public string $messageBody = '';

    public bool $showPreview = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('whatsapp.send') ?? false;
    }

    public function mount(): void
    {
        $template = MessageTemplate::query()->where('type', MessageType::Broadcast->value)->first();
        $this->messageBody = $template?->body ?? "Halo {nama},\n\nInformasi penting dari layanan WiFi kami:\n";
    }

    public function openPreview(): void
    {
        if (trim($this->messageBody) === '') {
            Notification::make()
                ->title('Isi pesan wajib diisi')
                ->warning()
                ->send();

            return;
        }

        $this->showPreview = true;
    }

    public function confirmSend(WhatsAppMessageService $service): void
    {
        if (trim($this->messageBody) === '') {
            Notification::make()->title('Isi pesan wajib diisi')->warning()->send();

            return;
        }

        $template = MessageTemplate::query()->where('type', MessageType::Broadcast->value)->first();
        $queued = 0;

        $this->recipientQuery()->chunkById(200, function ($customers) use ($service, $template, &$queued): void {
            foreach ($customers as $customer) {
                $rendered = $service->renderTemplate($this->messageBody, $customer);
                $msg = $service->enqueue(
                    customer: $customer,
                    type: MessageType::Broadcast,
                    body: $rendered,
                    template: $template,
                    createdBy: auth()->id(),
                );
                if ($msg) {
                    $queued++;
                }
            }
        });

        $this->showPreview = false;

        Notification::make()
            ->title("Berhasil mengantrekan {$queued} pesan")
            ->body('Pesan dijadwalkan bertahap dengan jeda acak 8–20 detik pada jam 08.00–20.00 WIB.')
            ->success()
            ->send();
    }

    /**
     * @return Builder<Customer>
     */
    private function recipientQuery(): Builder
    {
        $query = Customer::query()
            ->where('broadcast_opt_out', false)
            ->orderBy('name');

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->areaId !== '') {
            $query->where('area_id', (int) $this->areaId);
        }

        return $query;
    }

    #[Computed]
    public function recipientCount(): int
    {
        return $this->recipientQuery()->count();
    }

    #[Computed]
    public function optedOutCount(): int
    {
        $query = Customer::query()->where('broadcast_opt_out', true);
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->areaId !== '') {
            $query->where('area_id', (int) $this->areaId);
        }

        return $query->count();
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function previewRecipients(): Collection
    {
        return $this->recipientQuery()->limit(10)->get();
    }

    #[Computed]
    public function sampleRendered(): string
    {
        $sample = $this->recipientQuery()->first();
        if (! $sample) {
            return $this->messageBody;
        }

        return app(WhatsAppMessageService::class)->renderTemplate($this->messageBody, $sample);
    }

    /**
     * @return Collection<int, Area>
     */
    #[Computed]
    public function areas(): Collection
    {
        return Area::query()->orderBy('name')->get();
    }

    /**
     * @return array<string, string>
     */
    #[Computed]
    public function statusOptions(): array
    {
        return CustomerStatus::options();
    }
}
