<?php

namespace App\Models;

use App\Enum\DonorStatus;
use App\Enum\DonorType;
use App\Enum\Language;
use App\Enum\RecognitionPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Donor extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'donor_code',
        'type',
        'status',
        'name',
        'org_name',
        'salutation',
        'primary_phone',
        'email',
        'bank_account',
        'address',
        'country',
        'language',
        'recognition_preference',
        'relationship_owner_id',
        'consent_sms',
        'consent_whatsapp',
        'consent_email',
        'consent_newsletter',
        'consent_public_recognition',
        'notes',
        'lifetime_value',
        'total_pledged',
        'total_received',
        'first_donation_at',
        'last_donation_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => DonorType::class,
            'status' => DonorStatus::class,
            'language' => Language::class,
            'recognition_preference' => RecognitionPreference::class,
            'consent_sms' => 'boolean',
            'consent_whatsapp' => 'boolean',
            'consent_email' => 'boolean',
            'consent_newsletter' => 'boolean',
            'consent_public_recognition' => 'boolean',
            'lifetime_value' => 'decimal:2',
            'total_pledged' => 'decimal:2',
            'total_received' => 'decimal:2',
            'first_donation_at' => 'datetime',
            'last_donation_at' => 'datetime',
        ];
    }

    /**
     * The name shown on public pages. A donor is named only when they chose
     * ShowName AND separately consented to public recognition; anything less
     * renders as the anonymous label.
     */
    public function publicLabel(): string
    {
        return $this->recognition_preference === RecognitionPreference::ShowName
            && $this->consent_public_recognition
            ? $this->name
            : __('transparency.anonymous');
    }

    // ── Relationships ──────────────────────────────────────────────────────
    public function contacts(): HasMany
    {
        return $this->hasMany(DonorContact::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function donationForms(): HasMany
    {
        return $this->hasMany(DonationForm::class);
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function relationshipOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'relationship_owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Scopes ─────────────────────────────────────────────────────────────
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('org_name', 'like', "%{$term}%")
                ->orWhere('primary_phone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('donor_code', 'like', "%{$term}%");
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'donor_code', 'type', 'status', 'name', 'org_name',
                'primary_phone', 'email', 'recognition_preference',
                'relationship_owner_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
