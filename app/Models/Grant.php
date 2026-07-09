<?php

namespace App\Models;

use App\Enum\GrantStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Grant extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'funder_name',
        'donor_id',
        'status',
        'amount_requested',
        'amount_awarded',
        'currency',
        'fund_id',
        'campaign_id',
        'submission_deadline',
        'decision_date',
        'agreement_signed_at',
        'start_date',
        'end_date',
        'purpose',
        'compliance_notes',
        'manager_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => GrantStatus::class,
            'amount_requested' => 'decimal:2',
            'amount_awarded' => 'decimal:2',
            'submission_deadline' => 'date',
            'decision_date' => 'date',
            'agreement_signed_at' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(GrantMilestone::class)->orderBy('due_date');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('title', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('funder_name', 'like', "%{$term}%"));
    }

    public function totalDisbursed(): float
    {
        return (float) $this->milestones()
            ->whereNotNull('completed_at')
            ->where('type', \App\Enum\GrantMilestoneType::Disbursement->value)
            ->sum('amount');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'title', 'funder_name', 'status', 'amount_requested', 'amount_awarded', 'manager_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
