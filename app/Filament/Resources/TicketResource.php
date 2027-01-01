<?php

namespace App\Filament\Resources;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\TicketResource\Pages;
use App\Models\Customer;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $modelLabel = 'Tiket Gangguan';

    protected static ?string $pluralModelLabel = 'Tiket Gangguan';

    protected static ?string $navigationLabel = 'Tiket Gangguan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Tiket Gangguan')
                ->columns(2)
                ->components([
                    TextInput::make('code')
                        ->label('Kode Tiket')
                        ->disabled()
                        ->dehydrated(false)
                        ->visibleOn('edit'),
                    Select::make('customer_id')
                        ->label('Pelanggan')
                        ->options(fn (): array => Customer::query()->orderBy('name')->get()
                            ->mapWithKeys(fn (Customer $c): array => [$c->id => "{$c->code} - {$c->name}"])->all())
                        ->searchable()
                        ->nullable()
                        ->placeholder('Infrastruktur / Tanpa Pelanggan'),
                    Select::make('category')
                        ->label('Kategori Gangguan')
                        ->options([
                            'LOS / Kabel Putus' => 'LOS / Kabel Putus',
                            'Lambat / Tidak Stabil' => 'Lambat / Tidak Stabil',
                            'Modem / ONT Rusak' => 'Modem / ONT Rusak',
                            'Ganti Password WiFi' => 'Ganti Password WiFi',
                            'Pindah Titik / Pasang Ulang' => 'Pindah Titik / Pasang Ulang',
                            'Lainnya' => 'Lainnya',
                        ])
                        ->required(),
                    Select::make('priority')
                        ->label('Prioritas')
                        ->options(TicketPriority::options())
                        ->default(TicketPriority::Medium->value)
                        ->required(),
                    Select::make('technician_id')
                        ->label('Teknisi')
                        ->relationship(
                            name: 'technician',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn ($query) => $query->role(['teknisi', 'owner', 'admin']),
                        )
                        ->searchable()
                        ->preload()
                        ->placeholder('Belum ditugaskan'),
                    Select::make('status')
                        ->label('Status')
                        ->options(TicketStatus::options())
                        ->default(TicketStatus::Open->value)
                        ->required(),
                    Textarea::make('description')
                        ->label('Keluhan / Deskripsi')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                    Textarea::make('resolution_note')
                        ->label('Catatan Penyelesaian')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('Lampiran Foto')
                ->components([
                    Repeater::make('attachments')
                        ->relationship()
                        ->hiddenLabel()
                        ->columns(2)
                        ->addActionLabel('Tambah Foto')
                        ->defaultItems(0)
                        ->schema([
                            FileUpload::make('file_path')
                                ->label('Foto')
                                ->disk('local')
                                ->directory('ticket-attachments')
                                ->visibility('private')
                                ->image()
                                ->maxSize(3072)
                                ->required(),
                            TextInput::make('caption')
                                ->label('Keterangan Foto')
                                ->maxLength(255),
                        ]),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Tiket')
                ->columns(3)
                ->components([
                    TextEntry::make('code')->label('Kode')->copyable(),
                    TextEntry::make('customer.name')
                        ->label('Pelanggan / Lokasi')
                        ->placeholder(fn (Ticket $record): string => $record->odp?->name ?? $record->router?->name ?? 'Infrastruktur'),
                    TextEntry::make('source')
                        ->label('Sumber')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => $state === 'auto_monitoring' ? 'Otomatis' : 'Manual')
                        ->color(fn (?string $state): string => $state === 'auto_monitoring' ? 'warning' : 'gray'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (TicketStatus $state): string => $state->label())
                        ->color(fn (TicketStatus $state): string => $state->color()),
                    TextEntry::make('category')->label('Kategori'),
                    TextEntry::make('priority')
                        ->label('Prioritas')
                        ->badge()
                        ->formatStateUsing(fn (TicketPriority $state): string => $state->label())
                        ->color(fn (TicketPriority $state): string => $state->color()),
                    TextEntry::make('technician.name')->label('Teknisi')->placeholder('Belum ditugaskan'),
                    TextEntry::make('description')->label('Deskripsi')->columnSpanFull(),
                    TextEntry::make('resolution_note')->label('Catatan Penyelesaian')->placeholder('-')->columnSpanFull(),
                    TextEntry::make('resolved_at')->label('Waktu Selesai')->dateTime('d M Y H:i')->placeholder('-'),
                    TextEntry::make('closed_at')->label('Waktu Ditutup')->dateTime('d M Y H:i')->placeholder('-'),
                ]),

            Section::make('Lampiran Foto')
                ->components([
                    RepeatableEntry::make('attachments')
                        ->hiddenLabel()
                        ->columns(2)
                        ->schema([
                            TextEntry::make('caption')->label('Keterangan')->placeholder('Foto'),
                            TextEntry::make('file_path')
                                ->label('Lihat Foto')
                                ->formatStateUsing(fn (): string => 'Buka Foto')
                                ->url(fn ($record): string => route('admin.downloads.ticket-attachment', $record), true),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->copyable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan / Lokasi')
                    ->default(fn (Ticket $record): string => $record->odp?->name ?? $record->router?->name ?? 'Infrastruktur')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Ticket $record): string => ($record->source === 'auto_monitoring' ? '[Otomatis] ' : '').$record->category),
                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->formatStateUsing(fn (TicketPriority $state): string => $state->label())
                    ->color(fn (TicketPriority $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('technician.name')->label('Teknisi')->placeholder('Belum ada')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (TicketStatus $state): string => $state->label())
                    ->color(fn (TicketStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(TicketStatus::options()),
                SelectFilter::make('priority')->label('Prioritas')->options(TicketPriority::options()),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat Detail'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
                ActionGroup::make([
                    Action::make('resolve')
                        ->label('Selesaikan')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (Ticket $record): bool => in_array($record->status, [TicketStatus::Open, TicketStatus::InProgress], true))
                        ->form([
                            Textarea::make('resolution_note')
                                ->label('Catatan Penyelesaian')
                                ->required(),
                        ])
                        ->action(function (Ticket $record, array $data, $livewire): void {
                            $record->update([
                                'status' => TicketStatus::Resolved,
                                'resolution_note' => $data['resolution_note'],
                                'resolved_at' => now(),
                            ]);
                            Notification::make()->title("Tiket {$record->code} selesai")->success()->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        }),
                    Action::make('close')
                        ->label('Tutup')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('gray')
                        ->visible(fn (Ticket $record): bool => $record->status === TicketStatus::Resolved)
                        ->requiresConfirmation()
                        ->action(function (Ticket $record, $livewire): void {
                            $record->update([
                                'status' => TicketStatus::Closed,
                                'closed_at' => now(),
                            ]);
                            Notification::make()->title("Tiket {$record->code} ditutup")->success()->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        }),
                ])->tooltip('Aksi Lainnya'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'view' => Pages\ViewTicket::route('/{record}'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
