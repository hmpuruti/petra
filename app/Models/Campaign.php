<?php

namespace App\Models;

use App\Enum\CampaignStatus;
use App\Enum\CampaignType;
use App\Enum\DonationStatus;
use App\Enum\PledgeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Campaign extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'slug',
        'description',
        'type',
        'status',
        'target_amount',
        'currency',
        'start_date',
        'end_date',
        'is_public',
        'is_restricted',
        'fund_id',
        'manager_id',
        'total_pledged',
        'total_received',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CampaignType::class,
            'status' => CampaignStatus::class,
            'target_amount' => 'decimal:2',
            'total_pledged' => 'decimal:2',
            'total_received' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_public' => 'boolean',
            'is_restricted' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Campaign $campaign) {
            if (blank($campaign->slug)) {
                $campaign->slug = Str::slug($campaign->title);
            }
        });
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('title', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%"));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CampaignStatus::Active->value);
    }

    /**
     * Refresh the cached received/pledged rollups from the ledger.
     */
    public function recalculateTotals(): void
    {
        $this->total_received = $this->donations()
            ->whereIn('status', DonationStatus::effectiveValues())
            ->sum('amount');

        $this->total_pledged = $this->pledges()
            ->whereNotIn('status', [PledgeStatus::Cancelled->value, PledgeStatus::Converted->value])
            ->sum('amount');

        $this->save();
    }

    public function progressPercent(): int
    {
        if ((float) $this->target_amount <= 0) {
            return 0;
        }

        return (int) min(100, round(((float) $this->total_received / (float) $this->target_amount) * 100));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'title', 'type', 'status', 'target_amount', 'fund_id', 'manager_id', 'is_public', 'is_restricted'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
