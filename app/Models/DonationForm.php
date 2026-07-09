<?php

namespace App\Models;

use App\Enum\DonationChannel;
use App\Enum\DonationFormStatus;
use App\Enum\DonationPurpose;
use App\Enum\RecognitionPreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DonationForm extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'reference',
        'donor_id',
        'donor_name',
        'phone',
        'email',
        'amount',
        'currency',
        'purpose',
        'is_pledge',
        'payment_method',
        'recognition_preference',
        'consent',
        'dedication',
        'proof_path',
        'status',
        'campaign_id',
        'fund_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'purpose' => DonationPurpose::class,
            'is_pledge' => 'boolean',
            'payment_method' => DonationChannel::class,
            'recognition_preference' => RecognitionPreference::class,
            'consent' => 'boolean',
            'status' => DonationFormStatus::class,
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['reference', 'donor_id', 'amount', 'status', 'payment_method'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
