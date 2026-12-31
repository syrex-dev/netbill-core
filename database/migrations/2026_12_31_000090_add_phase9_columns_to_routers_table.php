<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->boolean('read_only')->default(true)->after('is_active');
            $table->boolean('verify_ssl')->default(false)->after('use_ssl');
            $table->unsignedInteger('winbox_port')->default(8291)->after('port');
            $table->string('managed_comment_prefix', 50)->default('TantriCell')->after('isolation_profile');
            $table->string('last_identity', 100)->nullable()->after('last_status');
            $table->string('last_routeros_version', 60)->nullable()->after('last_identity');
            $table->string('last_board_name', 100)->nullable()->after('last_routeros_version');
            $table->string('last_architecture', 50)->nullable()->after('last_board_name');
            $table->string('last_uptime', 60)->nullable()->after('last_architecture');
            $table->unsignedSmallInteger('last_cpu_load')->nullable()->after('last_uptime');
            $table->unsignedBigInteger('last_free_memory')->nullable()->after('last_cpu_load');
            $table->unsignedBigInteger('last_total_memory')->nullable()->after('last_free_memory');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn([
                'read_only',
                'verify_ssl',
                'winbox_port',
                'managed_comment_prefix',
                'last_identity',
                'last_routeros_version',
                'last_board_name',
                'last_architecture',
                'last_uptime',
                'last_cpu_load',
                'last_free_memory',
                'last_total_memory',
            ]);
        });
    }
};
