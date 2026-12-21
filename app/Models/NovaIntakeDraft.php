<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One private, encrypted work-in-progress source form per staff member. Never visible to anyone else. */
class NovaIntakeDraft extends Model
{
    public const TTL_DAYS = 30;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }
}
