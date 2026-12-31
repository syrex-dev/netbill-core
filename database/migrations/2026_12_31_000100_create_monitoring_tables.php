<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->boolean('is_online')->default(false)->after('status')->index();
            $table->timestamp('last_seen_at')->nullable()->after('is_online')->index();
            $table->string('last_ip_address', 45)->nullable()->after('last_seen_at');
            $table->string('last_caller_id', 64)->nullable()->after('last_ip_address');
        });

        Schema::create('customer_session_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('pppoe_username', 100)->index();
            $table->string('event', 20); // connected | disconnected
            $table->string('ip_address', 45)->nullable();
            $table->string('caller_id', 64)->nullable();
            $table->string('uptime', 64)->nullable();
            $table->unsignedBigInteger('rx_bytes')->nullable();
            $table->unsignedBigInteger('tx_bytes')->nullable();
            $table->timestamp('occurred_at')->index();

            $table->index(['customer_id', 'occurred_at']);
            $table->index(['router_id', 'event', 'occurred_at']);
        });

        Schema::create('router_traffic_samples', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('interface_name', 100);
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->unsignedBigInteger('rx_delta_bytes')->default(0);
            $table->unsignedBigInteger('tx_delta_bytes')->default(0);
            $table->unsignedBigInteger('rx_bps')->default(0);
            $table->unsignedBigInteger('tx_bps')->default(0);
            $table->timestamp('sampled_at')->index();

            $table->index(['router_id', 'interface_name', 'sampled_at']);
        });

        Schema::create('customer_traffic_samples', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->unsignedBigInteger('rx_bytes')->default(0);
            $table->unsignedBigInteger('tx_bytes')->default(0);
            $table->unsignedBigInteger('rx_delta_bytes')->default(0);
            $table->unsignedBigInteger('tx_delta_bytes')->default(0);
            $table->timestamp('sampled_at')->index();

            $table->index(['customer_id', 'sampled_at']);
        });

        Schema::create('router_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('type', 40); // router_offline | mass_disconnect | router_recovered
            $table->string('severity', 20)->default('warning'); // info | warning | critical
            $table->text('message');
            $table->unsignedInteger('affected_count')->default(0);
            $table->string('channel', 30)->default('whatsapp');
            $table->boolean('notified')->default(false);
            $table->timestamp('created_at')->index();

            $table->index(['router_id', 'type', 'created_at']);
        });

        Schema::create('router_backups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('router_id')->constrained('routers')->cascadeOnDelete();
            $table->string('filename', 255);
            $table->string('storage_path', 255);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum_sha256', 64)->nullable();
            $table->boolean('simulated')->default(true);
            $table->string('status', 20)->default('success'); // success | failed
            $table->text('error_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->index();

            $table->index(['router_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_backups');
        Schema::dropIfExists('router_alerts');
        Schema::dropIfExists('customer_traffic_samples');
        Schema::dropIfExists('router_traffic_samples');
        Schema::dropIfExists('customer_session_events');

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(['is_online', 'last_seen_at', 'last_ip_address', 'last_caller_id']);
        });
    }
};
