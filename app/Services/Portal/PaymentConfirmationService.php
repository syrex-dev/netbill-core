<?php

namespace App\Services\Portal;

use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\MessageTemplate;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Services\Billing\PaymentService;
use App\Services\WhatsApp\WhatsAppMessageService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class PaymentConfirmationService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly WhatsAppMessageService $whatsapp,
    ) {}

    public function approve(PaymentConfirmation $confirmation, User $reviewer): Payment
    {
        if (! $reviewer->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            throw new InvalidArgumentException('Hanya Owner atau Admin yang dapat memverifikasi bukti transfer.');
        }

        $payment = DB::transaction(function () use ($confirmation, $reviewer): Payment {
            /** @var PaymentConfirmation $locked */
            $locked = PaymentConfirmation::query()
                ->with('customer')
                ->whereKey($confirmation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new InvalidArgumentException('Konfirmasi transfer ini sudah diproses sebelumnya.');
            }

            if (! $locked->customer) {
                throw new InvalidArgumentException('Data pelanggan tidak ditemukan.');
            }

            $note = "Verifikasi transfer manual {$locked->bank_name} a.n. {$locked->sender_name}";
            if ($locked->note) {
                $note .= " - {$locked->note}";
            }

            $payment = $this->payments->recordPayment(
                customer: $locked->customer,
                amount: (int) $locked->amount,
                method: PaymentMethod::Transfer,
                receiver: $reviewer,
                proofPath: $locked->proof_path,
                notes: $note,
            );

            $locked->update([
                'status' => 'approved',
                'payment_id' => $payment->id,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            return $payment;
        });

        // Antrekan konfirmasi WA bila template aktif (jangan gagalkan verifikasi bila WA bermasalah)
        try {
            $template = MessageTemplate::query()
                ->where('type', MessageType::PaymentReceived->value)
                ->where('is_active', true)
                ->first();

            if ($template && $payment->customer) {
                $body = $this->whatsapp->renderTemplate($template->body, $payment->customer, $payment->allocations->first()?->invoice);
                $this->whatsapp->enqueue(
                    customer: $payment->customer,
                    type: MessageType::PaymentReceived,
                    body: $body,
                    invoice: $payment->allocations->first()?->invoice,
                    template: $template,
                    idempotencyKey: "payment:{$payment->id}:type:payment_received",
                    createdBy: $reviewer->id,
                );
            }
        } catch (Throwable) {
            // Abaikan error WA agar pencatatan pembayaran tetap aman
        }

        return $payment;
    }

    public function reject(PaymentConfirmation $confirmation, User $reviewer, string $reason): PaymentConfirmation
    {
        if (! $reviewer->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            throw new InvalidArgumentException('Hanya Owner atau Admin yang dapat menolak bukti transfer.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($confirmation, $reviewer, $reason): PaymentConfirmation {
            /** @var PaymentConfirmation $locked */
            $locked = PaymentConfirmation::query()
                ->whereKey($confirmation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new InvalidArgumentException('Konfirmasi transfer ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $locked->fresh();
        });
    }
}
