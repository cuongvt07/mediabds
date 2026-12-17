<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaValuation extends Model
{
    public const TYPES = [
        'asking', 'market_asking', 'verified_transaction', 'government_reference',
        'ai_estimate', 'comparison_estimate', 'expert_proposal', 'approved_final',
    ];

    public const STATUSES = ['recorded', 'proposed', 'approved', 'rejected', 'superseded'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'reviewed_at' => 'datetime',
            'evidence' => 'array',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(RealEstateListing::class, 'listing_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
