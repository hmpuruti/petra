<?php

use App\Enum\PaymentRequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile-money payment requests (STK pushes). Each row is the audit spine of a
 * single push attempt: it is created before the gateway is ever contacted, and
 * only settles into a Donation once DigiCash confirms the payment. The gateway
 * ids let the callback trigger re-verify by our own PETRA-PAY reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // PETRA-PAY-YYYY-NNNNNN
            $table->decimal('amount', 14, 2);
            $table->string('phone', 20);
            $table->string('carrier', 20);
            $table->unsignedTinyInteger('status')->default(PaymentRequestStatus::Pending->value);

            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained()->nullOnDelete();

            $table->string('gateway_payment_id')->nullable();   // DigiCash payment id
            $table->string('gateway_reference')->nullable();    // partner transaction id
            $table->text('response_message')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_requests');
    }
};
