<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // fixed_per_tx | fixed_monthly | percent
            $table->string('commission_type', 24)->default('fixed_per_tx')->after('commission_percent');
            $table->unsignedBigInteger('commission_fixed_amount')->default(0)->after('commission_type');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['commission_type', 'commission_fixed_amount']);
        });
    }
};
