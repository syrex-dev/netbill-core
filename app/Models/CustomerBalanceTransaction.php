<?php

namespace App\Models;

use App\Enums\BalanceTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerBalanceTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'payment_id',
        'invoice_id',
        'type',
        'amount',
        'balance_after',
        'note',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => BalanceTransactionType::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
