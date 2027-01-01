<?php

namespace App\Filament\Resources\MessageResource\Pages;

use App\Enums\MessageType;
use App\Filament\Resources\MessageResource;
use App\Models\Customer;
use App\Services\WhatsApp\WhatsAppMessageService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListMessages extends ListRecords
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('queue_reminders')
                ->label('Jalankan Pengingat Otomatis')
                ->icon(Heroicon::OutlinedClock)
                ->color('warning')
                ->visible(fn (): bool => auth()->user()?->can('whatsapp.send') ?? false)
                ->requiresConfirmation()
                ->action(function (): void {
                    $result = app(WhatsAppMessageService::class)->queueInvoiceReminders();

                    Notification::make()
                        ->title('Antrean pengingat selesai')
                        ->body("{$result['queued']} pesan dimasukkan ke antrean, {$result['skipped']} dilewati.")
                        ->success()
                        ->send();
                }),
            Action::make('send_manual')
                ->label('Kirim Pesan Manual')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->visible(fn (): bool => auth()->user()?->can('whatsapp.send') ?? false)
                ->form([
                    Select::make('customer_id')
                        ->label('Pelanggan')
                        ->options(fn (): array => Customer::query()->orderBy('name')->get()
                            ->mapWithKeys(fn (Customer $c): array => [$c->id => "{$c->code} - {$c->name} ({$c->phone})"])->all())
                        ->searchable()
                        ->required(),
                    Textarea::make('body')
                        ->label('Isi Pesan (variabel: {nama})')
                        ->rows(4)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $customer = Customer::query()->findOrFail($data['customer_id']);
                    $service = app(WhatsAppMessageService::class);
                    $rendered = $service->renderTemplate($data['body'], $customer);

                    $msg = $service->enqueue(
                        customer: $customer,
                        type: MessageType::Broadcast,
                        body: $rendered,
                        createdBy: auth()->id(),
                        dispatchImmediately: true,
                    );

                    Notification::make()
                        ->title($msg ? 'Pesan dimasukkan ke antrean' : 'Pesan tidak dikirim (pelanggan opt-out)')
                        ->{$msg ? 'success' : 'warning'}()
                        ->send();
                }),
        ];
    }
}
