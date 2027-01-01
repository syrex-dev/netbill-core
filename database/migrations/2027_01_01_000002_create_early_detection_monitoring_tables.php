<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('incident_key', 160)->index();
            $table->string('category', 60)->index();
            $table->string('severity', 20)->default('warning');
            $table->string('status', 20)->default('suspected')->index(); // suspected | open | recovered
            $table->foreignId('router_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('odp_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location_label', 200)->default('');
            $table->unsignedInteger('affected_count')->default(0);
            $table->json('affected_customers')->nullable();
            $table->text('suspected_cause')->nullable();
            $table->unsignedInteger('consecutive_hits')->default(0);
            $table->unsignedInteger('consecutive_ok')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamp('recovery_notified_at')->nullable();
            $table->timestamps();

            $table->index(['incident_key', 'status']);
        });

        Schema::create('monitoring_heartbeats', function (Blueprint $table): void {
            $table->string('check_key', 80)->primary();
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 20)->default('ok');
            $table->text('last_message')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropForeign(['customer_id']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();

            $table->foreignId('router_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->foreignId('odp_id')->nullable()->after('router_id')->constrained()->nullOnDelete();
            $table->string('source', 30)->default('manual')->after('status')->index();
            $table->foreignId('incident_id')->nullable()->after('source')->constrained('monitoring_incidents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropForeign(['incident_id']);
            $table->dropForeign(['odp_id']);
            $table->dropForeign(['router_id']);
            $table->dropColumn(['incident_id', 'source', 'odp_id', 'router_id']);

            $table->dropForeign(['customer_id']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::dropIfExists('monitoring_heartbeats');
        Schema::dropIfExists('monitoring_incidents');
    }
};
