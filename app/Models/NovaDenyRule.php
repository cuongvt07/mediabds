<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A persistent DENY rule: beats any grant. Never deleted — disabling keeps who, when and why. */
class NovaDenyRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'disabled_at' => 'datetime'];
    }

    public function subjectUser(): BelongsTo { return $this->belongsTo(User::class, 'subject_user_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(RealEstateListing::class, 'listing_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function disabler(): BelongsTo { return $this->belongsTo(User::class, 'disabled_by_user_id'); }

    public function scopeInForce(Builder $query): Builder
    {
        return $query->whereNull('disabled_at')->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isInForce(): bool
    {
        return $this->disabled_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
