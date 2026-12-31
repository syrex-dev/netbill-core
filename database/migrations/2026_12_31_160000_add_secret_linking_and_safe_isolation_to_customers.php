<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->boolean('auto_isolation_enabled')->default(false)->after('isolation_exempt');
            $table->string('original_pppoe_profile', 100)->nullable()->after('pppoe_username');
        });

        if (DB::getDriverName() === 'pgsql') {
            $duplicates = DB::select(
                "SELECT COALESCE(router_id, 0) AS rid, pppoe_username, COUNT(*) AS total
                 FROM customers
                 WHERE pppoe_username IS NOT NULL AND pppoe_username <> ''
                 GROUP BY COALESCE(router_id, 0), pppoe_username
                 HAVING COUNT(*) > 1"
            );

            if (! empty($duplicates)) {
                $first = $duplicates[0];
                throw new RuntimeException(
                    "Ditemukan duplikat PPPoE secret per router (router_id={$first->rid}, pppoe_username={$first->pppoe_username}, total={$first->total}). Rapikan sebelum migrasi."
                );
            }

            DB::statement('DROP INDEX IF EXISTS customers_pppoe_username_unique');
            DB::statement(
                "CREATE UNIQUE INDEX customers_router_pppoe_username_unique
                 ON customers ((COALESCE(router_id, 0)), pppoe_username)
                 WHERE pppoe_username IS NOT NULL AND pppoe_username <> ''"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS customers_router_pppoe_username_unique');
            DB::statement(
                "CREATE UNIQUE INDEX customers_pppoe_username_unique
                 ON customers (pppoe_username)
                 WHERE pppoe_username IS NOT NULL AND pppoe_username <> ''"
            );
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['auto_isolation_enabled', 'original_pppoe_profile']);
        });
    }
};
