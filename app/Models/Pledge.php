<?php

namespace App\Models;

use App\Enum\DonationChannel;
use App\Enum\PledgeStatus;
use App\Enum\PledgeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Pledge extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'pledge_ref',
        'donor_id',
        'campaign_id',
        'fund_id',
        'donation_form_id',
        'type',
        'status',
        'amount',
        'currency',
        'pledged_date',
        'expected_date',
        'payment_method',
        'assigned_to',
        'reminder_pref',
        'notes',
        'amount_paid',
        'balance',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => PledgeType::class,
            'status' => PledgeStatus::class,
            'payment_method' => DonationChannel::class,
            'amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance' => 'decimal:2',
            'pledged_date' => 'date',
            'expected_date' => 'date',
        ];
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

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PledgeSchedule::class)->orderBy('installment_no');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('pledge_ref', 'like', "%{$term}%")
                ->orWhereHas('donor', fn (Builder $d) => $d->where('name', 'like', "%{$term}%")
                    ->orWhere('donor_code', 'like', "%{$term}%"));
        });
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', [
            PledgeStatus::Confirmed->value,
            PledgeStatus::ReminderScheduled->value,
            PledgeStatus::PartiallyPaid->value,
            PledgeStatus::Overdue->value,
        ]);
    }

    /**
     * Recompute paid/balance/status from effective donations. Keeps the pledge
     * status in step with the ledger without duplicating money data.
     */
    public function recalculate(): void
    {
        $paid = $this->donations()
            ->whereIn('status', \App\Enum\DonationStatus::effectiveValues())
            ->sum('amount');

        $this->amount_paid = $paid;
        $this->balance = max(0, (float) $this->amount - (float) $paid);

        if (! $this->status->isClosed()) {
            if ($paid <= 0) {
                $this->status = $this->isOverdue() ? PledgeStatus::Overdue : $this->status;
            } elseif ($this->balance <= 0.01) {
                $this->status = PledgeStatus::FullyPaid;
            } else {
                $this->status = $this->isOverdue() ? PledgeStatus::Overdue : PledgeStatus::PartiallyPaid;
            }
        }

        $this->save();
    }

    public function isOverdue(): bool
    {
        return $this->expected_date
            && $this->expected_date->isPast()
            && (float) $this->balance > 0.01;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['pledge_ref', 'donor_id', 'type', 'status', 'amount', 'expected_date', 'assigned_to'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
