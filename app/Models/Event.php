<?php

namespace App\Models;

use App\Enum\DonationStatus;
use App\Enum\EventStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Event extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'status',
        'is_ticketed',
        'ticket_price',
        'event_date',
        'venue',
        'target_amount',
        'currency',
        'campaign_id',
        'manager_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'is_ticketed' => 'boolean',
            'ticket_price' => 'decimal:2',
            'event_date' => 'date',
            'target_amount' => 'decimal:2',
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

    public function guests(): HasMany
    {
        return $this->hasMany(EventGuest::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(EventExpense::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VolunteerAssignment::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%"));
    }

    public function totalIncome(): float
    {
        return (float) $this->donations()
            ->whereIn('status', DonationStatus::effectiveValues())
            ->sum('amount');
    }

    public function totalExpenses(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'status', 'event_date', 'target_amount'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
