<?php

namespace App\Models;

use App\Enum\DonationChannel;
use App\Enum\Language;
use App\Enum\ReceiptStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Receipt extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'receipt_no',
        'donation_id',
        'donor_id',
        'amount',
        'currency',
        'channel',
        'reference',
        'campaign_id',
        'fund_id',
        'language',
        'status',
        'issued_at',
        'issued_by',
        'pdf_path',
        'sent_log',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'channel' => DonationChannel::class,
            'language' => Language::class,
            'status' => ReceiptStatus::class,
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
            'sent_log' => 'array',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('receipt_no', 'like', "%{$term}%")
            ->orWhere('reference', 'like', "%{$term}%")
            ->orWhereHas('donor', fn (Builder $d) => $d->where('name', 'like', "%{$term}%")));
    }

    public function isVoided(): bool
    {
        return $this->status === ReceiptStatus::Voided;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['receipt_no', 'donation_id', 'amount', 'status', 'void_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
