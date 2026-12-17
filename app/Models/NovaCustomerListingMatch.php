<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaCustomerListingMatch extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['criteria' => 'array', 'reviewed_at' => 'datetime']; }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function need(): BelongsTo { return $this->belongsTo(NovaCustomerNeed::class, 'customer_need_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(RealEstateListing::class); }
}
