<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('collector_id')
                ->nullable()
                ->after('area_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->index('collector_id');
        });

        Schema::table('installation_leads', function (Blueprint $table): void {
            $table->foreignId('registered_by')
                ->nullable()
                ->after('technician_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('collector_id')
                ->nullable()
                ->after('registered_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->index(['registered_by', 'status']);
            $table->index('collector_id');
        });
    }

    public function down(): void
    {
        Schema::table('installation_leads', function (Blueprint $table): void {
            $table->dropIndex(['registered_by', 'status']);
            $table->dropIndex(['collector_id']);
            $table->dropConstrainedForeignId('collector_id');
            $table->dropConstrainedForeignId('registered_by');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropIndex(['collector_id']);
            $table->dropConstrainedForeignId('collector_id');
        });
    }
};
