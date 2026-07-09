<?php

namespace App\Models;

use App\Enum\VolunteerStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Volunteer extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'skills',
        'availability',
        'emergency_contact',
        'background_checked',
        'status',
        'donor_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => VolunteerStatus::class,
            'background_checked' => 'boolean',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VolunteerAssignment::class)->orderByDesc('assigned_date');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('code', 'like', "%{$term}%")
            ->orWhere('skills', 'like', "%{$term}%"));
    }

    public function totalHours(): float
    {
        return (float) $this->assignments()->sum('hours');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'status', 'background_checked', 'donor_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
