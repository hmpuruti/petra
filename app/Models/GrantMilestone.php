<?php

namespace App\Models;

use App\Enum\GrantMilestoneType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrantMilestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'grant_id',
        'type',
        'title',
        'due_date',
        'amount',
        'completed_at',
        'completed_by',
        'donation_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => GrantMilestoneType::class,
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function grant(): BelongsTo
    {
        return $this->belongsTo(Grant::class);
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function isOverdue(): bool
    {
        return ! $this->completed_at
            && $this->due_date
            && $this->due_date->isPast();
    }
}
