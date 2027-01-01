<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_deposits', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('collector_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('entry_source', 24)->default('collector_app'); // collector_app | admin_manual
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('expected_cash_amount')->default(0);
            $table->string('method', 20)->default('cash'); // cash | transfer
            $table->string('proof_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->timestamp('deposited_at');
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();

            $table->index(['collector_id', 'status']);
            $table->index(['status', 'deposited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_deposits');
    }
};
