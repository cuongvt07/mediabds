<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NovaCustomerNeed extends Model
{
    public const LIFECYCLE_STATUSES = ['new', 'consulting', 'matched', 'callback', 'viewing', 'negotiating', 'transacted', 'paused'];
    protected $guarded = [];
    protected function casts(): array { return ['is_active' => 'boolean', 'budget_from' => 'decimal:0', 'budget_to' => 'decimal:0', 'area_from' => 'decimal:2', 'area_to' => 'decimal:2']; }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function matches(): HasMany { return $this->hasMany(NovaCustomerListingMatch::class, 'customer_need_id'); }
    public function appointments(): HasMany { return $this->hasMany(NovaCustomerAppointment::class, 'customer_need_id')->latest('scheduled_at'); }
}
