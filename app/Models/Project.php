<?php

namespace App\Models;

use App\Enum\DonationStatus;
use App\Enum\ProjectMilestone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Project extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'campaign_id',
        'name',
        'description',
        'budget',
        'funded',
        'spent',
        'committed',
        'milestone',
        'manager_id',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'milestone' => ProjectMilestone::class,
            'budget' => 'decimal:2',
            'funded' => 'decimal:2',
            'spent' => 'decimal:2',
            'committed' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * Refresh the cached funded rollup from allocated donations.
     */
    public function recalculateFunded(): void
    {
        $this->funded = $this->donations()
            ->whereIn('status', DonationStatus::effectiveValues())
            ->sum('amount');

        $this->save();
    }

    public function fundingGap(): float
    {
        return max(0, (float) $this->budget - (float) $this->funded);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'campaign_id', 'budget', 'milestone', 'manager_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
