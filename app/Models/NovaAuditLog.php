<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaAuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** The audit trail is append-only: rows are never edited or removed through the application. */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Nhật ký kiểm toán không được sửa.'));
        static::deleting(fn () => throw new \LogicException('Nhật ký kiểm toán không được xóa.'));
    }

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
