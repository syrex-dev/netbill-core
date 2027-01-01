<?php

namespace App\Filament\Resources;

use App\Enums\CollectorDepositStatus;
use App\Enums\UserRole;
use App\Filament\Resources\CollectorDepositResource\Pages;
use App\Models\CollectorDeposit;
use App\Models\User;
use App\Services\Billing\CollectorDepositService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Throwable;
use UnitEnum;

class CollectorDepositResource extends Resource
{
    protected static ?string $model = CollectorDeposit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static string|UnitEnum|null $navigationGroup = 'Tagihan & Pembayaran';

    protected static ?string $modelLabel = 'Setoran Kolektor';

    protected static ?string $pluralModelLabel = 'Setoran Kolektor';

    protected static ?string $navigationLabel = 'Setoran Kolektor';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null
            && ($user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])
                || $user->can('payments.record')
                || $user->can('reports.finance'));
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = CollectorDeposit::query()
            ->where('status', CollectorDepositStatus::Pending->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->components([
                    Section::make('Form Penerimaan Setoran')
                        ->description('Input langsung oleh Admin/Owner saat kolektor menyerahkan uang - termasuk ketika kolektor tidak membawa HP. Status langsung tercatat Diterima.')
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->columns(['default' => 1, 'md' => 2])
                        ->components([
                            Select::make('collector_id')
                                ->label('Kolektor')
                                ->options(fn (): array => User::query()
                                    ->role(UserRole::Collector->value)
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->default(fn (): ?int => request()->integer('collector') ?: null)
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set): void {
                                    if (! $state) {
                                        $set('amount', null);

                                        return;
                                    }
                                    $summary = app(CollectorDepositService::class)->cashSummary((int) $state);
                                    $set('amount', $summary['cash_on_hand'] > 0 ? $summary['cash_on_hand'] : null);
                                })
                                ->required()
                                ->columnSpanFull(),

                            TextInput::make('amount')
                                ->label('Nominal Diserahkan (Rp)')
                                ->numeric()
                                ->minValue(1)
                                ->prefix('Rp')
                                ->live(debounce: 250)
                                ->default(function (): ?int {
                                    $cid = request()->integer('collector');
                                    if ($cid <= 0) {
                                        return null;
                                    }
                                    $summary = app(CollectorDepositService::class)->cashSummary($cid);

                                    return $summary['cash_on_hand'] > 0 ? $summary['cash_on_hand'] : null;
                                })
                                ->hintActions([
                                    Action::make('fill_full')
                                        ->label('Lunas Semua')
                                        ->action(function (callable $get, callable $set): void {
                                            $cid = (int) ($get('collector_id') ?: 0);
                                            if ($cid <= 0) {
                                                return;
                                            }
                                            $s = app(CollectorDepositService::class)->cashSummary($cid);
                                            $set('amount', $s['cash_on_hand'] > 0 ? $s['cash_on_hand'] : null);
                                        }),
                                    Action::make('fill_half')
                                        ->label('50%')
                                        ->action(function (callable $get, callable $set): void {
                                            $cid = (int) ($get('collector_id') ?: 0);
                                            if ($cid <= 0) {
                                                return;
                                            }
                                            $s = app(CollectorDepositService::class)->cashSummary($cid);
                                            $half = (int) round($s['cash_on_hand'] / 2);
                                            $set('amount', $half > 0 ? $half : null);
                                        }),
                                ])
                                ->required(),

                            Select::make('method')
                                ->label('Metode Setoran')
                                ->options([
                                    'cash' => 'Tunai (Serah Terima Langsung)',
                                    'transfer' => 'Transfer Manual',
                                ])
                                ->default('cash')
                                ->required(),

                            DateTimePicker::make('deposited_at')
                                ->label('Waktu Penyerahan')
                                ->default(now())
                                ->seconds(false)
                                ->required(),

                            FileUpload::make('proof_path')
                                ->label('Foto Bukti Setoran / Transfer (Opsional)')
                                ->disk('local')
                                ->directory('collector-deposits')
                                ->visibility('private')
                                ->image()
                                ->maxSize(3072),

                            Textarea::make('notes')
                                ->label('Catatan Penerimaan (Opsional)')
                                ->placeholder('Contoh: Kolektor tidak membawa HP, uang tunai diterima di rumah/kantor.')
                                ->rows(3)
                                ->columnSpanFull(),
                        ]),

                    Section::make('Posisi Kas & Cek Transaksi')
                        ->columnSpan(['default' => 1, 'lg' => 1])
                        ->components([
                            Placeholder::make('live_cash_summary')
                                ->hiddenLabel()
                                ->content(fn (callable $get) => view('filament.resources.collector-deposit.live-summary', [
                                    'collectorId' => (int) ($get('collector_id') ?: 0),
                                    'inputAmount' => (int) ($get('amount') ?: 0),
                                ])),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->description(fn (CollectorDeposit $record): string => $record->sourceLabel()),
                TextColumn::make('collector.name')
                    ->label('Kolektor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah((int) $state))
                    ->sortable()
                    ->description(fn (CollectorDeposit $record): string => $record->methodLabel()),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CollectorDepositStatus $state): string => $state->shortLabel())
                    ->color(fn (CollectorDepositStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('receiver.name')
                    ->label('Diterima Oleh')
                    ->placeholder('Belum diterima'),
                TextColumn::make('deposited_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(CollectorDepositStatus::options()),
                SelectFilter::make('method')
                    ->label('Metode')
                    ->options([
                        'cash' => 'Tunai',
                        'transfer' => 'Transfer',
                    ]),
                SelectFilter::make('collector_id')
                    ->label('Kolektor')
                    ->relationship('collector', 'name', modifyQueryUsing: fn (Builder $query) => $query->role(UserRole::Collector->value)),
            ])
            ->recordActions([
                Action::make('view_proof')
                    ->iconButton()
                    ->tooltip('Lihat Bukti')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->visible(fn (CollectorDeposit $record): bool => filled($record->proof_path))
                    ->url(fn (CollectorDeposit $record): string => route('admin.downloads.collector-deposit-proof', $record))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->label('Terima')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Terima Setoran')
                    ->modalDescription(fn (CollectorDeposit $record): string => 'Pastikan uang sebesar '.Money::formatRupiah($record->amount)." dari {$record->collector?->name} sudah benar-benar diterima.")
                    ->visible(fn (CollectorDeposit $record): bool => $record->status === CollectorDepositStatus::Pending)
                    ->form([
                        Textarea::make('notes')
                            ->label('Catatan Penerima (Opsional)')
                            ->rows(2),
                    ])
                    ->action(function (CollectorDeposit $record, array $data, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        try {
                            app(CollectorDepositService::class)->approve(
                                $record,
                                Auth::user(),
                                $data['notes'] ?? null,
                            );
                            Notification::make()
                                ->title("Setoran {$record->code} diterima")
                                ->success()
                                ->send();
                            $livewire->dispatch('collector-deposit-updated');
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal menerima setoran')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (CollectorDeposit $record): bool => $record->status === CollectorDepositStatus::Pending)
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (CollectorDeposit $record, array $data, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        try {
                            app(CollectorDepositService::class)->reject(
                                $record,
                                Auth::user(),
                                (string) $data['reason'],
                            );
                            Notification::make()
                                ->title("Setoran {$record->code} ditolak")
                                ->warning()
                                ->send();
                            $livewire->dispatch('collector-deposit-updated');
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Gagal menolak setoran')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCollectorDeposits::route('/'),
            'create' => Pages\CreateCollectorDeposit::route('/create'),
        ];
    }
}
