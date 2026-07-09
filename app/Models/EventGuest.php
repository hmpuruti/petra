<?php

namespace App\Models;

use App\Enum\GuestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventGuest extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'donor_id',
        'name',
        'phone',
        'email',
        'status',
        'party_size',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GuestStatus::class,
            'checked_in_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }
}
