<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Device extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'type',
        'brand',
        'model',
        'serial_number',
        'status',
        'customer_id',
        'purchased_at',
        'price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'purchased_at' => 'date',
            'price' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'type', 'serial_number', 'status', 'customer_id'])
            ->logOnlyDirty()
            ->useLogName('device');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeviceAssignment::class);
    }

    /**
     * Pinjamkan perangkat ke pelanggan dalam transaksi atomik.
     */
    public function loanTo(Customer $customer, ?User $actor = null, ?string $note = null): DeviceAssignment
    {
        return DB::transaction(function () use ($customer, $actor, $note): DeviceAssignment {
            /** @var Device $locked */
            $locked = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== DeviceStatus::Available) {
                throw new InvalidArgumentException("Perangkat {$locked->serial_number} sedang tidak berstatus Tersedia.");
            }

            $locked->update([
                'status' => DeviceStatus::Loaned,
                'customer_id' => $customer->id,
            ]);

            return DeviceAssignment::query()->create([
                'device_id' => $locked->id,
                'customer_id' => $customer->id,
                'assigned_at' => now(),
                'assigned_by' => $actor?->id,
                'note' => $note,
            ]);
        });
    }

    /**
     * Kembalikan perangkat dari pelanggan ke gudang (status Tersedia atau Rusak).
     */
    public function markReturned(DeviceStatus $nextStatus = DeviceStatus::Available, ?string $note = null): void
    {
        DB::transaction(function () use ($nextStatus, $note): void {
            /** @var Device $locked */
            $locked = static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            $activeAssignment = DeviceAssignment::query()
                ->where('device_id', $locked->id)
                ->whereNull('returned_at')
                ->latest('assigned_at')
                ->first();

            if ($activeAssignment) {
                $activeAssignment->update([
                    'returned_at' => now(),
                    'note' => $note ? trim(($activeAssignment->note ? $activeAssignment->note."\n" : '').$note) : $activeAssignment->note,
                ]);
            }

            $locked->update([
                'status' => $nextStatus,
                'customer_id' => null,
            ]);
        });
    }
}
