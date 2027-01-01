<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE routers ALTER COLUMN port SET DEFAULT 8729');
            DB::statement('ALTER TABLE routers ALTER COLUMN use_ssl SET DEFAULT true');
            DB::statement('ALTER TABLE routers ALTER COLUMN verify_ssl SET DEFAULT true');
        } else {
            Schema::table('routers', function (Blueprint $table) {
                $table->unsignedInteger('port')->default(8729)->change();
                $table->boolean('use_ssl')->default(true)->change();
                $table->boolean('verify_ssl')->default(true)->change();
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE routers ALTER COLUMN port SET DEFAULT 8728');
            DB::statement('ALTER TABLE routers ALTER COLUMN use_ssl SET DEFAULT false');
            DB::statement('ALTER TABLE routers ALTER COLUMN verify_ssl SET DEFAULT false');
        } else {
            Schema::table('routers', function (Blueprint $table) {
                $table->unsignedInteger('port')->default(8728)->change();
                $table->boolean('use_ssl')->default(false)->change();
                $table->boolean('verify_ssl')->default(false)->change();
            });
        }
    }
};
