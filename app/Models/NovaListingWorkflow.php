<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NovaListingWorkflow extends Model
{
    public const STATUSES = [
        'new_submitted', 'duplicate_check', 'pending_verification', 'needs_information',
        'pending_approval', 'approved', 'rejected', 'duplicate',
    ];

    protected $guarded = [];

    protected $hidden = [
        'precise_address', 'owner_name', 'owner_phone', 'legal_notes', 'media_paths',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'media_paths' => 'array',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(RealEstateListing::class, 'listing_id');
    }

    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by_user_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(RealEstateListing::class, 'duplicate_of_listing_id');
    }

    public function valuations(): HasMany
    {
        return $this->hasMany(NovaValuation::class, 'listing_id', 'listing_id')->latest();
    }
}
