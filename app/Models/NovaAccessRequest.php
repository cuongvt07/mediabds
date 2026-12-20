<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaAccessRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requester_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function revoker(): BelongsTo { return $this->belongsTo(User::class, 'revoked_by'); }
    public function listing(): BelongsTo { return $this->belongsTo(RealEstateListing::class, 'listing_id'); }

    /** An approved grant that has neither expired nor been revoked. */
    public function scopeActiveGrant(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isActiveGrant(): bool
    {
        return $this->status === 'approved' && $this->revoked_at === null && $this->expires_at?->isFuture() === true;
    }

    /** Display state: pending / active / expired / revoked / rejected / cancelled. */
    public function displayState(): string
    {
        if ($this->status === 'approved') {
            if ($this->revoked_at) return 'revoked';
            return $this->expires_at?->isFuture() ? 'active' : 'expired';
        }
        return $this->status;
    }
}
