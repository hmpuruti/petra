<?php

namespace App\Models;

use App\Enum\PledgeScheduleStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PledgeSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'pledge_id',
        'installment_no',
        'due_date',
        'amount',
        'amount_paid',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => PledgeScheduleStatus::class,
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(Pledge::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_date
            && $this->due_date->isPast()
            && ! $this->status->isSettled()
            && (float) $this->amount_paid < (float) $this->amount;
    }
}
