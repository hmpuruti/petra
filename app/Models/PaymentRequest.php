<?php

namespace App\Models;

use App\Enum\PaymentRequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A single mobile-money push attempt. Never trusts a callback payload — its
 * status only advances once {@see \App\Services\Payment\PaymentRequestService}
 * has re-verified with the gateway and (on success) written the Donation.
 */
class PaymentRequest extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'reference',
        'amount',
        'phone',
        'carrier',
        'donor_name',
        'status',
        'campaign_id',
        'event_id',
        'donation_form_id',
        'donation_id',
        'gateway_payment_id',
        'gateway_reference',
        'response_message',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentRequestStatus::class,
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function isTerminal(): bool
    {
        return $this->status instanceof PaymentRequestStatus && $this->status->isTerminal();
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function donationForm(): BelongsTo
    {
        return $this->belongsTo(DonationForm::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['reference', 'amount', 'phone', 'carrier', 'status', 'donation_id', 'gateway_payment_id', 'response_message'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
