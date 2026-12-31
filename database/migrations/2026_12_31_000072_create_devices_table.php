<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 50);
            $table->string('brand', 50)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->unique();
            $table->string('status', 20)->default('available');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('purchased_at')->nullable();
            $table->bigInteger('price')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
