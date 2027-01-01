<?php

namespace App\Services\Billing;

use App\Enums\CollectorDepositStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\CollectorDeposit;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CollectorDepositService
{
    /**
     * Hitung posisi kas tunai di tangan seorang kolektor.
     *
     * @return array{
     *     total_cash_collected: int,
     *     total_approved: int,
     *     total_pending: int,
     *     cash_on_hand: int,
     *     unsubmitted_cash: int,
     *     raw_balance: int
     * }
     */
    public function cashSummary(User|int $collector): array
    {
        $collectorId = $collector instanceof User ? $collector->id : $collector;

        $collected = (int) Payment::query()
            ->whereNull('voided_at')
            ->where('method', PaymentMethod::Cash->value)
            ->where('received_by', $collectorId)
            ->sum('amount');

        $approved = (int) CollectorDeposit::query()
            ->where('collector_id', $collectorId)
            ->where('status', CollectorDepositStatus::Approved->value)
            ->sum('amount');

        $pending = (int) CollectorDeposit::query()
            ->where('collector_id', $collectorId)
            ->where('status', CollectorDepositStatus::Pending->value)
            ->sum('amount');

        $rawBalance = $collected - $approved;

        return [
            'total_cash_collected' => $collected,
            'total_approved' => $approved,
            'total_pending' => $pending,
            'cash_on_hand' => max(0, $rawBalance),
            'unsubmitted_cash' => max(0, $rawBalance - $pending),
            'raw_balance' => $rawBalance,
        ];
    }

    /**
     * Ringkasan posisi kas seluruh kolektor aktif (untuk Admin/Owner).
     *
     * @return Collection<int, array{user: User, total_cash_collected: int, total_approved: int, total_pending: int, cash_on_hand: int, unsubmitted_cash: int, raw_balance: int}>
     */
    public function allCollectorsSummary(): Collection
    {
        return User::query()
            ->role(UserRole::Collector->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (User $user): array {
                return array_merge(['user' => $user], $this->cashSummary($user));
            });
    }

    /**
     * Pengajuan setoran dari aplikasi HP kolektor (status: Menunggu Konfirmasi).
     */
    public function submitByCollector(
        User $collector,
        int $amount,
        string $method = 'cash',
        ?string $proofPath = null,
        ?string $notes = null,
        ?CarbonInterface $depositedAt = null,
    ): CollectorDeposit {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal setoran harus lebih dari Rp 0.');
        }

        $method = $method === 'transfer' ? 'transfer' : 'cash';

        return DB::transaction(function () use ($collector, $amount, $method, $proofPath, $notes, $depositedAt): CollectorDeposit {
            $summary = $this->cashSummary($collector);

            return CollectorDeposit::query()->create([
                'collector_id' => $collector->id,
                'received_by' => null,
                'recorded_by' => $collector->id,
                'entry_source' => 'collector_app',
                'amount' => $amount,
                'expected_cash_amount' => $summary['cash_on_hand'],
                'method' => $method,
                'proof_path' => $proofPath,
                'status' => CollectorDepositStatus::Pending,
                'deposited_at' => $depositedAt ?? now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);
        });
    }

    /**
     * Pencatatan langsung oleh Admin/Owner ketika kolektor menyerahkan uang
     * tanpa membawa HP / tanpa menggunakan aplikasi kolektor. Langsung berstatus Diterima.
     */
    public function recordDirectByAdmin(
        User $adminOrOwner,
        User $collector,
        int $amount,
        string $method = 'cash',
        ?CarbonInterface $depositedAt = null,
        ?string $proofPath = null,
        ?string $notes = null,
    ): CollectorDeposit {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal setoran harus lebih dari Rp 0.');
        }

        $method = $method === 'transfer' ? 'transfer' : 'cash';

        return DB::transaction(function () use ($adminOrOwner, $collector, $amount, $method, $depositedAt, $proofPath, $notes): CollectorDeposit {
            $summary = $this->cashSummary($collector);

            return CollectorDeposit::query()->create([
                'collector_id' => $collector->id,
                'received_by' => $adminOrOwner->id,
                'recorded_by' => $adminOrOwner->id,
                'entry_source' => 'admin_manual',
                'amount' => $amount,
                'expected_cash_amount' => $summary['cash_on_hand'],
                'method' => $method,
                'proof_path' => $proofPath,
                'status' => CollectorDepositStatus::Approved,
                'deposited_at' => $depositedAt ?? now(),
                'verified_at' => now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : 'Diterima langsung (kolektor tanpa HP / input manual).',
            ]);
        });
    }

    /**
     * Konfirmasi penerimaan setoran yang diajukan kolektor (aman dari double-approve).
     */
    public function approve(CollectorDeposit $deposit, User $adminOrOwner, ?string $notes = null): CollectorDeposit
    {
        return DB::transaction(function () use ($deposit, $adminOrOwner, $notes): CollectorDeposit {
            $locked = CollectorDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            if ($locked->status !== CollectorDepositStatus::Pending) {
                throw new InvalidArgumentException('Setoran ini sudah diproses sebelumnya.');
            }

            $mergedNotes = trim((string) $locked->notes);
            if ($notes !== null && trim($notes) !== '') {
                $mergedNotes = $mergedNotes !== ''
                    ? $mergedNotes."\n[Penerima]: ".trim($notes)
                    : trim($notes);
            }

            $locked->update([
                'status' => CollectorDepositStatus::Approved,
                'received_by' => $adminOrOwner->id,
                'verified_at' => now(),
                'notes' => $mergedNotes !== '' ? $mergedNotes : null,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Tolak pengajuan setoran dengan alasan wajib.
     */
    public function reject(CollectorDeposit $deposit, User $adminOrOwner, string $reason): CollectorDeposit
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($deposit, $adminOrOwner, $cleanReason): CollectorDeposit {
            $locked = CollectorDeposit::query()->lockForUpdate()->findOrFail($deposit->id);

            if ($locked->status !== CollectorDepositStatus::Pending) {
                throw new InvalidArgumentException('Setoran ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => CollectorDepositStatus::Rejected,
                'received_by' => $adminOrOwner->id,
                'verified_at' => now(),
                'reject_reason' => $cleanReason,
            ]);

            return $locked->refresh();
        });
    }
}
