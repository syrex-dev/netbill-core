<?php

namespace App\Services\Billing;

use App\Enums\BalanceTransactionType;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Jobs\UnisolateCustomerJob;
use App\Models\Customer;
use App\Models\CustomerBalanceTransaction;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use App\Support\SequenceGenerator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    /**
     * Catat pembayaran dalam transaksi DB dengan penguncian baris:
     * 1. Buat nomor kwitansi urut (KWT/YYYY/MM/XXXX)
     * 2. Alokasikan ke tagihan tertua lebih dulu (Aturan #4)
     * 3. Kelebihan masuk ke saldo pelanggan (credit_balance + ledger mutasi)
     */
    public function recordPayment(
        Customer $customer,
        int $amount,
        PaymentMethod $method,
        User $receiver,
        ?CarbonInterface $paidAt = null,
        ?string $proofPath = null,
        ?string $notes = null,
    ): Payment {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih besar dari Rp 0.');
        }

        if ($receiver->isCollectorOnly()) {
            if ($method !== PaymentMethod::Cash) {
                throw new InvalidArgumentException('Kolektor hanya diperbolehkan mencatat pembayaran tunai.');
            }

            $inArea = $customer->area_id !== null
                && $receiver->assignedAreas()->whereKey($customer->area_id)->exists();
            if (! $inArea) {
                throw new InvalidArgumentException('Kolektor hanya diperbolehkan mencatat pembayaran di wilayah tugasnya.');
            }
        }

        $paidTimestamp = $paidAt ? CarbonImmutable::instance($paidAt) : CarbonImmutable::now();

        $payment = DB::transaction(function () use ($customer, $amount, $method, $receiver, $paidTimestamp, $proofPath, $notes): Payment {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $receiptNumber = SequenceGenerator::nextReceiptNumber($paidTimestamp);

            $payment = Payment::query()->create([
                'receipt_number' => $receiptNumber,
                'customer_id' => $lockedCustomer->id,
                'amount' => $amount,
                'unallocated_amount' => 0,
                'method' => $method,
                'proof_path' => $proofPath,
                'received_by' => $receiver->id,
                'paid_at' => $paidTimestamp,
                'notes' => $notes,
            ]);

            $remainingToAllocate = $amount;

            // Ambil tagihan belum lunas, urutkan tertua lebih dulu (due_date ASC, id ASC)
            $openInvoices = Invoice::query()
                ->where('customer_id', $lockedCustomer->id)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->orderBy('due_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($openInvoices as $invoice) {
                if ($remainingToAllocate <= 0) {
                    break;
                }

                $invoiceDue = max(0, (int) $invoice->total - (int) $invoice->paid_amount);
                if ($invoiceDue <= 0) {
                    continue;
                }

                $allocated = min($remainingToAllocate, $invoiceDue);

                PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $allocated,
                ]);

                $newPaidAmount = (int) $invoice->paid_amount + $allocated;
                $invoice->update([
                    'paid_amount' => $newPaidAmount,
                    'status' => $newPaidAmount >= (int) $invoice->total
                        ? InvoiceStatus::Paid
                        : InvoiceStatus::Partial,
                ]);

                $remainingToAllocate -= $allocated;
            }

            // Kelebihan pembayaran menjadi saldo pelanggan
            if ($remainingToAllocate > 0) {
                $newBalance = (int) $lockedCustomer->credit_balance + $remainingToAllocate;

                $lockedCustomer->update(['credit_balance' => $newBalance]);
                $payment->update(['unallocated_amount' => $remainingToAllocate]);

                CustomerBalanceTransaction::query()->create([
                    'customer_id' => $lockedCustomer->id,
                    'payment_id' => $payment->id,
                    'type' => BalanceTransactionType::Overpayment,
                    'amount' => $remainingToAllocate,
                    'balance_after' => $newBalance,
                    'note' => "Kelebihan pembayaran dari kwitansi {$receiptNumber}",
                    'created_by' => $receiver->id,
                    'created_at' => now(),
                ]);
            }

            return $payment->fresh(['customer', 'receiver', 'allocations.invoice']);
        });

        // Aturan bisnis #6: antrekan buka isolir otomatis secara asinkron dengan retry bila router mati
        if ($payment->customer && $payment->customer->status === CustomerStatus::Isolated) {
            $hasOverdue = Invoice::query()
                ->where('customer_id', $payment->customer_id)
                ->overdue()
                ->exists();

            if (! $hasOverdue) {
                UnisolateCustomerJob::dispatch($payment->customer_id, $receiver->id);
            }
        }

        return $payment;
    }

    /**
     * Pembatalan pembayaran (void) — hanya boleh dilakukan Owner.
     * Pembayaran tidak pernah dihapus; alokasi & saldo pelanggan dikembalikan secara atomik.
     */
    public function voidPayment(Payment $payment, string $reason, User $actor): Payment
    {
        if (! $actor->can('payments.void')) {
            throw new InvalidArgumentException('Hanya Owner yang berwenang membatalkan pembayaran.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($payment, $reason, $actor): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->isVoided()) {
                throw new InvalidArgumentException('Pembayaran ini sudah pernah dibatalkan.');
            }

            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($lockedPayment->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Kembalikan alokasi ke setiap tagihan terkait
            $allocations = PaymentAllocation::query()
                ->where('payment_id', $lockedPayment->id)
                ->get();

            foreach ($allocations as $allocation) {
                /** @var Invoice|null $invoice */
                $invoice = Invoice::query()
                    ->whereKey($allocation->invoice_id)
                    ->lockForUpdate()
                    ->first();

                if (! $invoice) {
                    continue;
                }

                $revertedPaid = max(0, (int) $invoice->paid_amount - (int) $allocation->amount);
                $newStatus = $invoice->status === InvoiceStatus::Cancelled
                    ? InvoiceStatus::Cancelled
                    : match (true) {
                        $revertedPaid >= (int) $invoice->total => InvoiceStatus::Paid,
                        $revertedPaid > 0 => InvoiceStatus::Partial,
                        default => InvoiceStatus::Unpaid,
                    };

                $invoice->update([
                    'paid_amount' => $revertedPaid,
                    'status' => $newStatus,
                ]);
            }

            // AUD-04: cegah saldo menjadi negatif jika kelebihan bayar sudah terpakai memotong tagihan lain
            if ((int) $lockedPayment->unallocated_amount > 0) {
                $reversal = (int) $lockedPayment->unallocated_amount;
                if ($reversal > (int) $lockedCustomer->credit_balance) {
                    throw new InvalidArgumentException(
                        'Kelebihan pembayaran dari kwitansi ini sudah terpakai untuk memotong tagihan lain. Batalkan atau sesuaikan tagihan terkait terlebih dahulu agar saldo pelanggan tidak menjadi negatif.'
                    );
                }

                $newBalance = (int) $lockedCustomer->credit_balance - $reversal;

                $lockedCustomer->update(['credit_balance' => $newBalance]);

                CustomerBalanceTransaction::query()->create([
                    'customer_id' => $lockedCustomer->id,
                    'payment_id' => $lockedPayment->id,
                    'type' => BalanceTransactionType::VoidReversal,
                    'amount' => -$reversal,
                    'balance_after' => $newBalance,
                    'note' => "Pembatalan kwitansi {$lockedPayment->receipt_number}: {$reason}",
                    'created_by' => $actor->id,
                    'created_at' => now(),
                ]);
            }

            $lockedPayment->update([
                'voided_at' => now(),
                'voided_by' => $actor->id,
                'void_reason' => $reason,
            ]);

            return $lockedPayment->fresh(['customer', 'voider', 'allocations.invoice']);
        });
    }
}
