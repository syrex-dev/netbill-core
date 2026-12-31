<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('phone', 20);
            $table->text('address');
            $table->foreignId('area_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pppoe_username', 100)->nullable();
            $table->unsignedSmallInteger('due_day');
            $table->string('status', 20)->default('active');
            $table->date('installed_at')->nullable();
            $table->date('stopped_at')->nullable();
            $table->text('stop_reason')->nullable();
            $table->bigInteger('credit_balance')->default(0);
            $table->boolean('isolation_exempt')->default(false);
            $table->boolean('broadcast_opt_out')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['area_id', 'status']);
            $table->index('package_id');
            $table->index(['due_day', 'status']);
            $table->index('phone');
            $table->index('name');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE UNIQUE INDEX customers_pppoe_username_unique ON customers (pppoe_username) WHERE pppoe_username IS NOT NULL AND pppoe_username <> ''"
            );
            DB::statement(
                'ALTER TABLE customers ADD CONSTRAINT customers_due_day_check CHECK (due_day >= 1 AND due_day <= 31)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
