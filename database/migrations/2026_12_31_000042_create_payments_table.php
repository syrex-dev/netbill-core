<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->bigInteger('unallocated_amount')->default(0);
            $table->string('method', 20)->default('cash');
            $table->string('proof_path', 255)->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at');
            $table->text('notes')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'paid_at']);
            $table->index(['received_by', 'paid_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE INDEX payments_paid_at_active_idx ON payments (paid_at) WHERE voided_at IS NULL'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
