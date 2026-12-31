<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('odp', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['name', 'rt', 'rw']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
