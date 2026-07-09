<?php

namespace App\Models;

use App\Enum\MatchState;
use App\Enum\MatchType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ReconciliationMatch extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'bank_statement_line_id',
        'donation_id',
        'donation_form_id',
        'pledge_id',
        'match_type',
        'confidence',
        'reasons',
        'state',
        'proposed_by',
        'proposed_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'match_type' => MatchType::class,
            'state' => MatchState::class,
            'reasons' => 'array',
            'proposed_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(BankStatementLine::class, 'bank_statement_line_id');
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function donationForm(): BelongsTo
    {
        return $this->belongsTo(DonationForm::class);
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(Pledge::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['bank_statement_line_id', 'donation_id', 'donation_form_id', 'pledge_id', 'match_type', 'confidence', 'state'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
