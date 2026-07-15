<?php

namespace App\Models;

use App\Enum\DonationChannel;
use App\Enum\DonationStatus;
use App\Enum\RecognitionPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Donation extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'donation_code',
        'donor_id',
        'pledge_id',
        'pledge_schedule_id',
        'donation_form_id',
        'amount',
        'currency',
        'channel',
        'reference',
        'external_txn_id',
        'paid_at',
        'recorded_at',
        'campaign_id',
        'fund_id',
        'project_id',
        'event_id',
        'is_restricted',
        'receipt_id',
        'status',
        'evidence_path',
        'approved_by',
        'approved_at',
        'voided_by',
        'voided_at',
        'void_reason',
        'created_by',
    ];

    /**
     * Public transparency figures are cached for cheap anonymous traffic.
     * Any ledger mutation can change a total, allocation, channel, or public
     * register row, so expire the snapshot as soon as the donation changes.
     */
    protected static function booted(): void
    {
        $forgetTransparency = fn () => Cache::forget('transparency.public');

        static::saved($forgetTransparency);
        static::deleted($forgetTransparency);
        static::restored($forgetTransparency);
    }

    protected function casts(): array
    {
        return [
            'channel' => DonationChannel::class,
            'status' => DonationStatus::class,
            'amount' => 'decimal:2',
            'is_restricted' => 'boolean',
            'paid_at' => 'date',
            'recorded_at' => 'datetime',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(Pledge::class);
    }

    public function pledgeSchedule(): BelongsTo
    {
        return $this->belongsTo(PledgeSchedule::class);
    }

    public function donationForm(): BelongsTo
    {
        return $this->belongsTo(DonationForm::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('donation_code', 'like', "%{$term}%")
                ->orWhere('reference', 'like', "%{$term}%")
                ->orWhere('external_txn_id', 'like', "%{$term}%")
                ->orWhereHas('donor', fn (Builder $d) => $d->where('name', 'like', "%{$term}%")
                    ->orWhere('donor_code', 'like', "%{$term}%"));
        });
    }

    public function scopeEffective(Builder $query): Builder
    {
        return $query->whereIn('status', DonationStatus::effectiveValues());
    }

    /**
     * Effective donations that may appear as itemised rows on public pages.
     * Gifts from donors who chose DoNotPublish still count in aggregates but
     * are never listed individually — even anonymised, a dated amount can be
     * identifying.
     */
    public function scopePubliclyListable(Builder $query): Builder
    {
        return $query->effective()->where(fn (Builder $q) => $q
            ->whereNull('donor_id')
            ->orWhereHas('donor', fn (Builder $d) => $d
                ->where('recognition_preference', '!=', RecognitionPreference::DoNotPublish->value)));
    }

    public function isPending(): bool
    {
        return $this->status === DonationStatus::Pending;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['donation_code', 'donor_id', 'pledge_id', 'amount', 'channel', 'status', 'reference', 'void_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
