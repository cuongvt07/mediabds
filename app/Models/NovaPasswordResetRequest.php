<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A staff member asking Admin to reset their password. It carries no credential; Admin verifies identity out of band. */
class NovaPasswordResetRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(NovaStaffProfile::class, 'staff_user_id', 'user_id');
    }
}
