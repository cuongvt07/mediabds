<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaPriceReference extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_corner_lot' => 'boolean',
            'land_area' => 'decimal:2',
            'front_width' => 'decimal:2',
            'construction_area' => 'decimal:2',
            'total_price' => 'decimal:2',
            'price_per_square_meter' => 'decimal:2',
            'observed_at' => 'date',
            'verified_at' => 'datetime',
            'evidence' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
