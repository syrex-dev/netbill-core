<?php

namespace App\Filament\Resources;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\PackageChangeRequestResource\Pages;
use App\Jobs\SyncCustomerToRouterJob;
use App\Models\PackageChangeRequest;
use App\Models\Router;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PackageChangeRequestResource extends Resource
{
    protected static ?string $model = PackageChangeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;

    protected static string|UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?string $modelLabel = 'Ajuan Ganti Paket';

    protected static ?string $pluralModelLabel = 'Ajuan Ganti Paket';

    protected static ?string $navigationLabel = 'Ajuan Ganti Paket';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PackageChangeRequest::query()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('currentPackage.name')->label('Paket Lama')->placeholder('-'),
                TextColumn::make('requestedPackage.name')->label('Paket Baru'),
                TextColumn::make('note')->label('Catatan')->limit(40)->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->authorize(fn (): bool => static::canViewAny())
                    ->visible(fn (PackageChangeRequest $record): bool => $record->status === 'pending')
                    ->action(function (PackageChangeRequest $record, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        if ($record->status !== 'pending' || ! $record->customer) {
                            return;
                        }

                        $record->customer->update(['package_id' => $record->requested_package_id]);
                        $record->update([
                            'status' => 'approved',
                            'reviewed_by' => Auth::id(),
                            'reviewed_at' => now(),
                            'rejection_reason' => null,
                        ]);

                        if (filled($record->customer->pppoe_username)
                            && $record->customer->status === CustomerStatus::Active
                            && ($record->customer->router_id || Router::query()->where('is_active', true)->exists())) {
                            SyncCustomerToRouterJob::dispatch($record->customer_id, 'update_profile', Auth::id());
                        }

                        Notification::make()
                            ->title('Perubahan paket disetujui')
                            ->body('Paket pelanggan diperbarui dan sinkronisasi profil router diantrekan bila terhubung.')
                            ->success()
                            ->send();
                        $livewire->redirect(static::getUrl('index'), navigate: true);
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize(fn (): bool => static::canViewAny())
                    ->visible(fn (PackageChangeRequest $record): bool => $record->status === 'pending')
                    ->form([
                        Textarea::make('rejection_reason')->label('Alasan Penolakan')->required()->maxLength(500),
                    ])
                    ->action(function (PackageChangeRequest $record, array $data, $livewire): void {
                        abort_unless(static::canViewAny(), 403);
                        if ($record->status !== 'pending') {
                            return;
                        }

                        $record->update([
                            'status' => 'rejected',
                            'reviewed_by' => Auth::id(),
                            'reviewed_at' => now(),
                            'rejection_reason' => trim((string) $data['rejection_reason']),
                        ]);

                        Notification::make()->title('Ajuan ganti paket ditolak')->warning()->send();
                        $livewire->redirect(static::getUrl('index'), navigate: true);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackageChangeRequests::route('/'),
        ];
    }
}
