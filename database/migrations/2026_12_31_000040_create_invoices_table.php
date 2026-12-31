<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('type', 20)->default('monthly');
            $table->char('period', 7)->nullable(); // YYYY-MM
            $table->date('due_date');
            $table->bigInteger('subtotal')->default(0);
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('total')->default(0);
            $table->bigInteger('paid_amount')->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->string('public_token', 64)->unique();
            $table->timestamp('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_date']);
            $table->index(['customer_id', 'status', 'due_date']);
            $table->index('period');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE UNIQUE INDEX invoices_unique_active_monthly_period ON invoices (customer_id, period) WHERE type = 'monthly' AND status <> 'cancelled'"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
