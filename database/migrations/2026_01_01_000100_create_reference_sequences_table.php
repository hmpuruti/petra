<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Atomic, gap-free source for every human-facing reference number in the system
 * (donation form refs PETRA-YYYY-NNNNNN, donor codes, pledge refs, receipt
 * numbers). One row per (prefix, year); incremented under a row lock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 32);
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedBigInteger('next_number')->default(0);
            $table->timestamps();

            $table->unique(['prefix', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_sequences');
    }
};
