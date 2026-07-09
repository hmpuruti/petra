<?php

namespace App\Models;

use App\Enum\BankImportFormat;
use App\Enum\BankImportStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BankStatementImport extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'bank',
        'format',
        'original_filename',
        'path',
        'account_no',
        'old_account_no',
        'currency',
        'statement_date',
        'period_start',
        'period_end',
        'opening_balance',
        'closing_balance',
        'total_debit',
        'total_credit',
        'computed_total_debit',
        'computed_total_credit',
        'lines_count',
        'duplicates_count',
        'status',
        'validation_issues',
        'imported_by',
    ];

    protected function casts(): array
    {
        return [
            'format' => BankImportFormat::class,
            'status' => BankImportStatus::class,
            'statement_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'opening_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'computed_total_debit' => 'decimal:2',
            'computed_total_credit' => 'decimal:2',
            'validation_issues' => 'array',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class)->orderBy('row_no');
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['original_filename', 'bank', 'status', 'lines_count'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
