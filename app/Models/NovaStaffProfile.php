<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovaStaffProfile extends Model
{
    public const ROLES = ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'];

    public const STATUSES = ['pending_approval', 'training', 'active', 'suspended', 'ended'];

    protected $guarded = [];

    /** A staff code is an identity: once issued it is never changed or reused (history and audit rows refer to it). */
    protected static function booted(): void
    {
        static::updating(function (self $profile) {
            if ($profile->isDirty('staff_code') && $profile->getOriginal('staff_code') !== null) {
                throw new \LogicException('Mã nhân viên đã cấp không được thay đổi.');
            }
        });
    }

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'password_change_required_at' => 'datetime', 'locked_until' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recruiter_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
