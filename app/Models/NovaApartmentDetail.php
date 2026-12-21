<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaApartmentDetail extends Model
{
    protected $guarded = [];

    /** Mapping from intake form keys to columns. */
    public const FORM_FIELDS = [
        'project_name' => 'project_name', 'tower' => 'tower', 'unit_code' => 'unit_code', 'unit_type' => 'unit_type',
        'net_area' => 'net_area', 'gross_area' => 'gross_area', 'floor_level' => 'floor_level',
        'balcony_direction' => 'balcony_direction', 'view_type' => 'view_type', 'negotiable_price' => 'negotiable_price',
        'red_book' => 'red_book', 'sale_contract' => 'sale_contract', 'ownership_term' => 'ownership_term', 'mortgage_status' => 'mortgage_status',
    ];

    protected function casts(): array
    {
        return ['net_area' => 'decimal:2', 'gross_area' => 'decimal:2', 'negotiable_price' => 'decimal:2'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(RealEstateListing::class, 'listing_id');
    }
}
