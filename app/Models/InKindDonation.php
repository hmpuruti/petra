<?php

namespace App\Models;

use App\Enum\InKindCategory;
use App\Enum\InKindStatus;
use App\Enum\ItemCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class InKindDonation extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'donor_id',
        'category',
        'item_name',
        'description',
        'quantity',
        'unit',
        'condition',
        'estimated_value',
        'currency',
        'value_approved_by',
        'value_approved_at',
        'date_promised',
        'date_received',
        'storage_location',
        'campaign_id',
        'fund_id',
        'project_id',
        'donation_id',
        'status',
        'disposed_at',
        'disposal_note',
        'disposed_by',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => InKindCategory::class,
            'condition' => ItemCondition::class,
            'status' => InKindStatus::class,
            'quantity' => 'decimal:2',
            'estimated_value' => 'decimal:2',
            'value_approved_at' => 'datetime',
            'date_promised' => 'date',
            'date_received' => 'date',
            'disposed_at' => 'datetime',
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function valueApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'value_approved_by');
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

        return $query->where(fn (Builder $q) => $q
            ->where('code', 'like', "%{$term}%")
            ->orWhere('item_name', 'like', "%{$term}%")
            ->orWhereHas('donor', fn (Builder $d) => $d->where('name', 'like', "%{$term}%")));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'donor_id', 'category', 'item_name', 'quantity', 'estimated_value', 'status', 'storage_location'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
