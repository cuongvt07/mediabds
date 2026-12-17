<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaTask extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'remind_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function need(): BelongsTo { return $this->belongsTo(NovaCustomerNeed::class, 'customer_need_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assignee_user_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
