<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaseStep extends Model
{
    public const PENDING = 'pending';
    public const SUBMITTED = 'submitted';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    /** Aprovada pelo assessor, mas ainda faltam campos/documentos obrigatórios: continua aberta. */
    public const PARTIAL = 'partial';

    protected $fillable = [
        'immigration_case_id', 'number', 'step_key', 'status', 'data', 'reviewed_data',
        'rejection_reason', 'submitted_at', 'reviewed_at', 'reviewed_by',
    ];

    protected $casts = [
        'data' => 'array',
        'reviewed_data' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function immigrationCase(): BelongsTo
    {
        return $this->belongsTo(ImmigrationCase::class, 'immigration_case_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CaseDocument::class);
    }
}
