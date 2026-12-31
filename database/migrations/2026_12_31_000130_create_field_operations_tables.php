<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odps', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->unsignedSmallInteger('total_ports')->default(8);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('odp_id')->nullable()->after('area_id')->constrained('odps')->nullOnDelete();
            $table->unsignedSmallInteger('odp_port')->nullable()->after('odp_id');
            $table->decimal('latitude', 10, 7)->nullable()->after('odp_port');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('commission_percent')->default(0)->after('is_active');
        });

        Schema::create('installation_leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 25);
            $table->text('address');
            $table->foreignId('area_id')->nullable()->constrained('areas')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new')->index(); // new | scheduled | installed | cancelled
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_leads');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('commission_percent');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('odp_id');
            $table->dropColumn(['odp_port', 'latitude', 'longitude']);
        });

        Schema::dropIfExists('odps');
    }
};
