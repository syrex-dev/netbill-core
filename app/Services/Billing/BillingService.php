<?php

namespace App\Services\Billing;

use App\Enums\BalanceTransactionType;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\CustomerBalanceTransaction;
use App\Models\Invoice;
use App\Models\Setting;
use App\Support\SequenceGenerator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BillingService
{
    /**
     * Aturan bisnis #2: tanggal 29–31 memakai hari terakhir bulan bila tanggalnya tidak ada.
     */
    public function resolveDueDate(int $dueDay, string $period): CarbonImmutable
    {
        $firstDay = CarbonImmutable::createFromFormat('Y-m-d', "{$period}-01")->startOfDay();
        $day = max(1, min(31, $dueDay));
        $effectiveDay = min($day, $firstDay->daysInMonth);

        return $firstDay->day($effectiveDay);
    }

    /**
     * Aturan bisnis #3: prorata = harga paket × hari aktif / jumlah hari bulan tersebut, dibulatkan ke rupiah.
     */
    public function calculateProrata(int $packagePrice, CarbonInterface $installedAt, ?int $activeDays = null): int
    {
        $date = CarbonImmutable::instance($installedAt);
        $daysInMonth = $date->daysInMonth;

        if ($activeDays === null) {
            // Hari aktif inklusif dari tanggal pasang sampai akhir bulan
            $activeDays = ($daysInMonth - $date->day) + 1;
        }

        $activeDays = max(0, min($daysInMonth, $activeDays));

        return (int) round(($packagePrice * $activeDays) / $daysInMonth);
    }

    /**
     * Terbitkan tagihan bulanan otomatis untuk pelanggan aktif/isolir (bukan berhenti)
     * yang jatuh temponya berada dalam jendela H-N (default H-7).
     *
     * @return array{created: int, skipped: int, period_window: string}
     */
    public function generateMonthlyInvoices(?CarbonInterface $asOf = null): array
    {
        $today = $asOf ? CarbonImmutable::instance($asOf)->startOfDay() : CarbonImmutable::today();
        $daysBefore = (int) Setting::getValue('billing.issue_days_before_due', 7);
        $targetEnd = $today->addDays(max(0, $daysBefore));
        // Jendela susulan (catch-up) default 14 hari ke belakang agar tagihan tidak terlewat bila scheduler sempat mati melewati jatuh tempo
        $catchupDays = max(0, (int) Setting::getValue('billing.catchup_days', 14));
        $lookbackStart = $today->subDays($catchupDays)->startOfDay();

        $periods = collect([
            $lookbackStart->format('Y-m'),
            $today->subMonthNoOverflow()->format('Y-m'),
            $today->format('Y-m'),
            $targetEnd->format('Y-m'),
        ])->unique()->sort()->values()->all();

        $created = 0;
        $skipped = 0;

        Customer::query()
            ->with('package')
            ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
            ->chunkById(200, function ($customers) use ($lookbackStart, $targetEnd, $periods, &$created, &$skipped): void {
                foreach ($customers as $customer) {
                    if (! $customer->package) {
                        $skipped++;

                        continue;
                    }

                    $installedAt = $customer->installed_at
                        ? CarbonImmutable::instance($customer->installed_at)->startOfDay()
                        : null;

                    foreach ($periods as $period) {
                        $dueDate = $this->resolveDueDate((int) $customer->due_day, $period);

                        if ($dueDate->lt($lookbackStart) || $dueDate->gt($targetEnd)) {
                            continue;
                        }

                        if ($installedAt !== null && $dueDate->lt($installedAt)) {
                            continue;
                        }

                        $exists = Invoice::query()
                            ->where('customer_id', $customer->id)
                            ->where('type', InvoiceType::Monthly->value)
                            ->where('period', $period)
                            ->where('status', '!=', InvoiceStatus::Cancelled->value)
                            ->exists();

                        if ($exists) {
                            $skipped++;

                            continue;
                        }

                        try {
                            $this->createMonthlyInvoiceForPeriod($customer, $period, $dueDate);
                            $created++;
                        } catch (UniqueConstraintViolationException) {
                            // Pengaman lapis kedua dari partial unique index PostgreSQL
                            $skipped++;
                        }
                    }
                }
            });

        return [
            'created' => $created,
            'skipped' => $skipped,
            'period_window' => "{$lookbackStart->toDateString()} s/d {$targetEnd->toDateString()}",
        ];
    }

    public function createMonthlyInvoiceForPeriod(
        Customer $customer,
        string $period,
        ?CarbonInterface $dueDate = null,
        ?int $createdBy = null,
        ?int $installationFee = null,
    ): Invoice {
        $customer->loadMissing('package');
        if (! $customer->package) {
            throw new InvalidArgumentException("Pelanggan {$customer->code} belum memiliki paket aktif.");
        }

        if ($customer->status === CustomerStatus::Stopped) {
            throw new InvalidArgumentException("Pelanggan {$customer->code} berstatus Berhenti sehingga tidak dapat dibuatkan tagihan baru.");
        }

        $resolvedDueDate = $dueDate
            ? CarbonImmutable::instance($dueDate)
            : $this->resolveDueDate((int) $customer->due_day, $period);

        $periodStart = CarbonImmutable::createFromFormat('Y-m-d', "{$period}-01")->startOfDay();
        $periodLabel = $periodStart->translatedFormat('F Y');
        $packagePrice = (int) $customer->package->price;
        $installedAt = $customer->installed_at
            ? CarbonImmutable::instance($customer->installed_at)->startOfDay()
            : null;

        $items = [];
        $billingMode = Setting::getValue('billing.mode', 'postpaid') === 'prepaid' ? 'prepaid' : 'postpaid';
        $prorataEnabled = (bool) Setting::getValue('billing.prorata_enabled', true);
        $isInstallMonth = $installedAt !== null && $installedAt->format('Y-m') === $period;

        if ($isInstallMonth && $installedAt->day > 1 && $prorataEnabled) {
            $activeDays = ($installedAt->daysInMonth - $installedAt->day) + 1;
            $prorataAmount = $this->calculateProrata($packagePrice, $installedAt, $activeDays);
            $modeLabel = $billingMode === 'prepaid' ? 'Prabayar' : 'Pascabayar';
            $items[] = [
                'item_type' => InvoiceItemType::Prorata->value,
                'description' => "Prorata {$modeLabel} Paket {$customer->package->name} ({$activeDays} hari aktif, {$installedAt->format('d M')}-{$installedAt->endOfMonth()->format('d M Y')})",
                'qty' => 1,
                'unit_price' => $prorataAmount,
            ];
        } else {
            $items[] = [
                'item_type' => InvoiceItemType::Package->value,
                'description' => "Biaya Paket {$customer->package->name} ({$periodLabel})",
                'qty' => 1,
                'unit_price' => $packagePrice,
            ];
        }

        // Tambahkan biaya pemasangan baru sekali saja pada tagihan pertama (berlaku untuk pascabayar & prabayar)
        $resolvedInstallFee = $installationFee ?? (int) Setting::getValue('billing.installation_fee', 0);
        if ($isInstallMonth && $resolvedInstallFee > 0) {
            $alreadyCharged = Invoice::query()
                ->where('customer_id', $customer->id)
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->whereHas('items', fn ($q) => $q->where('item_type', InvoiceItemType::Installation->value))
                ->exists();

            if (! $alreadyCharged) {
                $items[] = [
                    'item_type' => InvoiceItemType::Installation->value,
                    'description' => 'Biaya Pemasangan Baru',
                    'qty' => 1,
                    'unit_price' => $resolvedInstallFee,
                ];
            }
        }

        return $this->createInvoice(
            customer: $customer,
            type: InvoiceType::Monthly,
            period: $period,
            dueDate: $resolvedDueDate,
            items: $items,
            notes: null,
            createdBy: $createdBy,
        );
    }

    /**
     * Buat tagihan beserta item-itemnya dalam satu transaksi DB, dan otomatis potong saldo pelanggan bila tersedia.
     *
     * @param  list<array{item_type: string, description: string, qty?: int, unit_price: int}>  $items
     */
    public function createInvoice(
        Customer $customer,
        InvoiceType $type,
        ?string $period,
        CarbonInterface $dueDate,
        array $items,
        ?string $notes = null,
        ?int $createdBy = null,
        bool $applyCreditBalance = true,
    ): Invoice {
        if ($items === []) {
            throw new InvalidArgumentException('Tagihan harus memiliki minimal 1 item.');
        }

        return DB::transaction(function () use ($customer, $type, $period, $dueDate, $items, $notes, $createdBy, $applyCreditBalance): Invoice {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            if ($lockedCustomer->status === CustomerStatus::Stopped && $type === InvoiceType::Monthly) {
                throw new InvalidArgumentException("Pelanggan {$lockedCustomer->code} berstatus Berhenti sehingga tidak dibuatkan tagihan bulanan baru.");
            }

            $subtotal = 0;
            $discountAmount = 0;
            $preparedItems = [];

            foreach ($items as $item) {
                $itemType = $item['item_type'] instanceof InvoiceItemType
                    ? $item['item_type']
                    : InvoiceItemType::from((string) $item['item_type']);
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unitPrice = abs((int) $item['unit_price']);

                if ($itemType === InvoiceItemType::Discount) {
                    $amount = -($unitPrice * $qty);
                    $discountAmount += ($unitPrice * $qty);
                } else {
                    $amount = $unitPrice * $qty;
                    $subtotal += $amount;
                }

                $preparedItems[] = [
                    'item_type' => $itemType->value,
                    'description' => trim((string) $item['description']),
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'amount' => $amount,
                ];
            }

            if ($discountAmount > $subtotal) {
                throw new InvalidArgumentException('Total diskon tidak boleh melebihi subtotal tagihan.');
            }

            $total = $subtotal - $discountAmount;

            $invoice = Invoice::query()->create([
                'number' => SequenceGenerator::nextInvoiceNumber($period),
                'customer_id' => $lockedCustomer->id,
                'type' => $type,
                'period' => $period,
                'due_date' => CarbonImmutable::instance($dueDate)->toDateString(),
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'paid_amount' => 0,
                'credit_applied_amount' => 0,
                'status' => $total === 0 ? InvoiceStatus::Paid : InvoiceStatus::Unpaid,
                'public_token' => Str::random(40),
                'issued_at' => now(),
                'notes' => $notes,
                'created_by' => $createdBy,
            ]);

            $invoice->items()->createMany($preparedItems);

            // Potong saldo pelanggan otomatis bila ada kelebihan bayar sebelumnya
            if ($applyCreditBalance && $total > 0 && $lockedCustomer->credit_balance > 0) {
                $deduction = min((int) $lockedCustomer->credit_balance, $total);
                $newBalance = (int) $lockedCustomer->credit_balance - $deduction;

                $lockedCustomer->update(['credit_balance' => $newBalance]);

                $invoice->update([
                    'paid_amount' => $deduction,
                    'credit_applied_amount' => $deduction,
                    'status' => $deduction >= $total ? InvoiceStatus::Paid : InvoiceStatus::Partial,
                ]);

                CustomerBalanceTransaction::query()->create([
                    'customer_id' => $lockedCustomer->id,
                    'invoice_id' => $invoice->id,
                    'type' => BalanceTransactionType::InvoiceDeduction,
                    'amount' => -$deduction,
                    'balance_after' => $newBalance,
                    'note' => "Pemotongan otomatis saldo untuk tagihan {$invoice->number}",
                    'created_by' => $createdBy,
                    'created_at' => now(),
                ]);
            }

            return $invoice->fresh(['items', 'customer']);
        });
    }

    public function cancelInvoice(Invoice $invoice, string $reason, ?int $userId = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === InvoiceStatus::Cancelled) {
                throw new InvalidArgumentException('Tagihan ini sudah dibatalkan.');
            }

            if ($locked->paid_amount > 0) {
                throw new InvalidArgumentException('Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan. Batalkan pembayaran terkait terlebih dahulu.');
            }

            $locked->update([
                'status' => InvoiceStatus::Cancelled,
                'voided_at' => now(),
                'void_reason' => trim($reason),
            ]);

            return $locked->fresh();
        });
    }
}
