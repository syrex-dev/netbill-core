<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_resellers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 25);
            $table->text('address')->nullable();
            $table->unsignedTinyInteger('commission_percent')->default(10);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('mikrotik_profile', 100);
            $table->unsignedInteger('duration_hours')->default(24);
            $table->unsignedInteger('validity_days')->default(30);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('reseller_price');
            $table->string('speed_label', 40)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('voucher_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->foreignId('voucher_package_id')->constrained('voucher_packages')->cascadeOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained('voucher_resellers')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('unit_reseller_price');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('synced_to_router')->default(false);
            $table->timestamps();
        });

        Schema::create('hotspot_vouchers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('voucher_batches')->cascadeOnDelete();
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->foreignId('voucher_package_id')->constrained('voucher_packages')->cascadeOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained('voucher_resellers')->nullOnDelete();
            $table->string('username', 64)->unique();
            $table->string('password', 64);
            $table->string('status', 20)->default('available')->index(); // available | sold | used | expired | disabled
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('reseller_price');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('sold_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->boolean('router_synced')->default(false);
            $table->text('router_sync_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'reseller_id']);
            $table->index(['batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotspot_vouchers');
        Schema::dropIfExists('voucher_batches');
        Schema::dropIfExists('voucher_packages');
        Schema::dropIfExists('voucher_resellers');
    }
};
