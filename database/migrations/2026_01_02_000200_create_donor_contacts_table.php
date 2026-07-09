<?php

use App\Enum\ContactType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('type')->default(ContactType::Phone->value);
            $table->string('label')->nullable();
            $table->string('value');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index('donor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_contacts');
    }
};
