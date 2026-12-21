<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\Customer;
use App\Models\NovaListingWorkflow;
use App\Models\NovaNotification;
use App\Models\NovaPasswordResetRequest;
use App\Models\NovaStaffProfile;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NovaStaffManagementService
{
    public function createStaff(User $actor, array $data): NovaStaffProfile
    {
        $this->assertAdmin($actor);

        validator($data, [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'nova_role' => ['required', 'in:team_lead_ctv,ctv,team_lead_expert,expert,consultant'],
            'status' => ['required', 'in:training,active'],
            'staff_code' => ['required', 'string', 'max:64'],
            'manager_user_id' => ['nullable', 'integer'],
            'recruiter_user_id' => ['nullable', 'integer'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data): NovaStaffProfile {
            $user = User::query()->where('phone', $data['phone'])->lockForUpdate()->first();
            $passwordChosenByAdmin = false;

            if ($user && $user->novaStaffProfile()->exists()) {
                throw ValidationException::withMessages(['phone' => 'Tài khoản này đã có hồ sơ NOVA.']);
            }

            if (! $user) {
                if (blank($data['password'] ?? null)) {
                    throw ValidationException::withMessages(['password' => 'Tài khoản mới cần mật khẩu cá nhân.']);
                }

                $user = User::query()->create([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?: null,
                    'password' => Hash::make($data['password']),
                ]);
                $passwordChosenByAdmin = true;
            } else {
                $user->forceFill(['name' => $data['name']])->save();
            }

            $role = $data['nova_role'];
            $status = $data['status'];
            if ($status === 'active' && Hash::check('password', (string) $user->password)) {
                throw ValidationException::withMessages(['status' => 'Tài khoản hiện dùng mật khẩu mặc định. Hãy để trạng thái Đào tạo và đặt mật khẩu riêng bằng lệnh quản trị CLI trước khi kích hoạt.']);
            }
            $managerId = $this->resolveManager($actor, $role, $data['manager_user_id'] ?? null, $status);
            $recruiterId = $data['recruiter_user_id'] ?: null;

            if ($recruiterId && (int) $recruiterId === (int) $user->id) {
                throw ValidationException::withMessages(['recruiter_user_id' => 'Không thể chọn chính nhân sự này làm người tuyển dụng.']);
            }
            if ($recruiterId && ! NovaStaffProfile::query()->where('user_id', $recruiterId)->where('status', 'active')->exists()) {
                throw ValidationException::withMessages(['recruiter_user_id' => 'Người tuyển dụng phải là nhân sự NOVA đang hoạt động.']);
            }

            $profile = NovaStaffProfile::query()->create([
                'user_id' => $user->id,
                'staff_code' => $data['staff_code'],
                'nova_role' => $role,
                'status' => $status,
                'recruiter_user_id' => $recruiterId,
                'created_by_user_id' => $actor->id,
                'activated_at' => $status === 'active' ? now() : null,
                'password_change_required_at' => $passwordChosenByAdmin ? now() : null,
            ]);

            if ($managerId) {
                $branch = $this->branchForRole($role);
                NovaStaffRelationship::query()->create([
                    'staff_user_id' => $user->id,
                    'manager_user_id' => $managerId,
                    'branch' => $branch,
                    'status' => 'active',
                    'effective_from' => today(),
                    'requested_by_user_id' => $actor->id,
                    'approved_by_user_id' => $actor->id,
                    'approved_at' => now(),
                    'reason' => 'Thiết lập quan hệ quản lý khi tạo hồ sơ nhân sự.',
                ]);
            }

            $this->audit($actor, 'staff.created', $profile, null, [
                'user_id' => $user->id,
                'staff_code' => $profile->staff_code,
                'nova_role' => $profile->nova_role,
                'status' => $profile->status,
                'manager_user_id' => $managerId,
                'recruiter_user_id' => $recruiterId,
            ]);

            return $profile;
        });
    }

    public function changeStatus(User $actor, int $staffUserId, string $status): NovaStaffProfile
    {
        $this->assertAdmin($actor);

        if (! in_array($status, ['training', 'active', 'suspended', 'ended'], true)) {
            throw ValidationException::withMessages(['status' => 'Trạng thái nhân sự không hợp lệ.']);
        }
        if (in_array($status, ['suspended', 'ended'], true)) {
            throw ValidationException::withMessages(['status' => 'Cần thực hiện bàn giao hồ sơ nghiệp vụ trước khi khóa hoặc kết thúc nhân sự.']);
        }

        return DB::transaction(function () use ($actor, $staffUserId, $status): NovaStaffProfile {
            $profile = NovaStaffProfile::query()->with('user')->lockForUpdate()->where('user_id', $staffUserId)->firstOrFail();
            if ($profile->nova_role === 'admin' && (int) $profile->user_id === (int) $actor->id) {
                throw ValidationException::withMessages(['status' => 'Không thể tự khóa hoặc kết thúc quyền Admin đang sử dụng.']);
            }

            $oldStatus = $profile->status;
            if ($oldStatus === $status) {
                return $profile;
            }

            if ($oldStatus === 'ended') {
                throw ValidationException::withMessages(['status' => 'Hồ sơ đã ngừng hợp tác; cần quy trình tái ký riêng để mở lại.']);
            }

            $allowedNextStatuses = match ($oldStatus) {
                'pending_approval' => ['training'],
                'training', 'suspended' => ['active'],
                default => [],
            };
            if (! in_array($status, $allowedNextStatuses, true)) {
                throw ValidationException::withMessages(['status' => 'Chuyển trạng thái này không thuộc luồng nhân sự được phép.']);
            }

            if (in_array($status, ['suspended', 'ended'], true) && NovaStaffRelationship::query()
                ->where('manager_user_id', $profile->user_id)
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->exists()) {
                throw ValidationException::withMessages(['status' => 'Hãy chuyển các nhân sự trực thuộc trước khi khóa hoặc kết thúc hồ sơ trưởng nhóm.']);
            }

            if ($status === 'active' && in_array($profile->nova_role, ['ctv', 'expert'], true)
                && ! NovaStaffRelationship::query()->where('staff_user_id', $profile->user_id)->where('status', 'active')->whereNull('effective_until')->exists()) {
                throw ValidationException::withMessages(['status' => 'Hãy gán nhân sự vào trưởng nhóm đang hoạt động trước khi cấp quyền đăng nhập.']);
            }

            if ($status === 'active' && ! $profile->activated_at) {
                $profile->activated_at = now();
            }
            $profile->status = $status;
            $profile->save();

            if ($status === 'ended') {
                $this->endActiveAssignments($profile->user_id);
            }

            $this->audit($actor, 'staff.status_changed', $profile, ['status' => $oldStatus], ['status' => $status]);

            return $profile;
        });
    }

    /**
     * Admin sets a one-time temporary password for someone who proved who they are out of band (phone call, in person).
     * The new password is returned once for Admin to pass on and is never stored or logged; the person must replace it at
     * their next sign-in, and every session they have is ended.
     */
    public function resetPasswordByAdmin(User $actor, int $staffUserId, string $reason): string
    {
        $this->assertAdmin($actor);
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'min:5', 'max:1000']], [
            'reason.required' => 'Hãy ghi cách bạn đã xác minh danh tính người này.', 'reason.min' => 'Ghi chú cần ít nhất 5 ký tự.',
        ])->validate();

        return DB::transaction(function () use ($actor, $staffUserId, $reason): string {
            $profile = NovaStaffProfile::query()->where('user_id', $staffUserId)->lockForUpdate()->firstOrFail();
            if ((int) $profile->user_id === (int) $actor->id) {
                throw ValidationException::withMessages(['reason' => 'Bạn tự đổi mật khẩu ở Hồ sơ cá nhân.']);
            }
            if (! in_array($profile->status, ['active', 'training', 'suspended'], true)) {
                throw ValidationException::withMessages(['reason' => 'Chỉ áp dụng cho nhân sự đang hoạt động, đào tạo hoặc tạm khóa.']);
            }

            $temporary = $this->temporaryPassword();
            User::query()->whereKey($profile->user_id)->lockForUpdate()->firstOrFail()->forceFill(['password' => $temporary, 'remember_token' => null])->save();
            $profile->forceFill(['password_change_required_at' => now(), 'failed_login_count' => 0, 'locked_until' => null])->save();
            $signedOut = DB::table('sessions')->where('user_id', $profile->user_id)->delete();
            NovaPasswordResetRequest::query()->where('staff_user_id', $profile->user_id)->where('status', 'pending')
                ->update(['status' => 'done', 'handled_by_user_id' => $actor->id, 'handled_at' => now(), 'handler_note' => trim($reason), 'updated_at' => now()]);
            $this->audit($actor, 'staff.password_reset.admin', $profile, null, ['user_id' => $profile->user_id, 'staff_code' => $profile->staff_code, 'sessions_ended' => $signedOut], trim($reason));

            return $temporary;
        });
    }

    public function dismissResetRequest(User $actor, int $requestId, string $reason): void
    {
        $this->assertAdmin($actor);
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'min:5', 'max:1000']], [
            'reason.required' => 'Hãy ghi lý do bỏ qua yêu cầu.', 'reason.min' => 'Ghi chú cần ít nhất 5 ký tự.',
        ])->validate();

        DB::transaction(function () use ($actor, $requestId, $reason): void {
            $request = NovaPasswordResetRequest::query()->whereKey($requestId)->where('status', 'pending')->lockForUpdate()->firstOrFail();
            $request->forceFill(['status' => 'dismissed', 'handled_by_user_id' => $actor->id, 'handled_at' => now(), 'handler_note' => trim($reason)])->save();
            $profile = NovaStaffProfile::query()->where('user_id', $request->staff_user_id)->first();
            if ($profile) $this->audit($actor, 'staff.password_reset_request.dismissed', $profile, null, ['staff_code' => $profile->staff_code], trim($reason));
        });
    }

    /** 16 characters from an alphabet without look-alikes (no 0/O, 1/l/I), shown as four groups to read aloud. */
    private function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $chars = '';
        for ($i = 0; $i < 16; $i++) $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        return implode('-', str_split($chars, 4));
    }

    /** Admin makes someone replace their password at the next page load. Does not sign them out or touch the password. */
    public function requirePasswordChange(User $actor, int $staffUserId, string $reason): NovaStaffProfile
    {
        $this->assertAdmin($actor);
        validator(['reason' => $reason], ['reason' => ['required', 'string', 'min:5', 'max:1000']], [
            'reason.required' => 'Hãy ghi lý do buộc đổi mật khẩu.', 'reason.min' => 'Lý do cần ít nhất 5 ký tự.',
        ])->validate();

        return DB::transaction(function () use ($actor, $staffUserId, $reason): NovaStaffProfile {
            $profile = NovaStaffProfile::query()->where('user_id', $staffUserId)->lockForUpdate()->firstOrFail();
            if ((int) $profile->user_id === (int) $actor->id) {
                throw ValidationException::withMessages(['reason' => 'Bạn tự đổi mật khẩu ở Hồ sơ cá nhân.']);
            }
            if (! in_array($profile->status, ['active', 'training', 'suspended'], true)) {
                throw ValidationException::withMessages(['reason' => 'Chỉ áp dụng cho nhân sự đang hoạt động, đào tạo hoặc tạm khóa.']);
            }
            if ($profile->password_change_required_at) {
                throw ValidationException::withMessages(['reason' => 'Nhân sự này đang được yêu cầu đổi mật khẩu.']);
            }

            $profile->forceFill(['password_change_required_at' => now()])->save();
            NovaNotification::query()->create([
                'recipient_user_id' => $profile->user_id, 'task_id' => null, 'type' => 'security',
                'title' => 'Bạn cần đổi mật khẩu NOVA',
                'body' => 'Quản trị viên yêu cầu bạn đặt mật khẩu mới. Vào Hồ sơ cá nhân → Đổi mật khẩu để tiếp tục dùng NOVA.',
                'dedupe_key' => 'password-change-required:' . Str::uuid(),
            ]);
            $this->audit($actor, 'staff.password_change_required', $profile, null, ['user_id' => $profile->user_id, 'staff_code' => $profile->staff_code], trim($reason));

            return $profile;
        });
    }

    public function handoverAndChangeStatus(User $actor, int $staffUserId, int $recipientUserId, string $status, string $reason): array
    {
        $this->assertAdmin($actor);
        validator([
            'status' => $status,
            'recipient_user_id' => $recipientUserId,
            'reason' => $reason,
        ], [
            'status' => ['required', 'in:suspended,ended'],
            'recipient_user_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $staffUserId, $recipientUserId, $status, $reason): array {
            $profile = NovaStaffProfile::query()->with('user')->lockForUpdate()->where('user_id', $staffUserId)->firstOrFail();
            $recipient = NovaStaffProfile::query()->with('user')->lockForUpdate()->where('user_id', $recipientUserId)->where('status', 'active')->firstOrFail();

            if ((int) $profile->user_id === (int) $recipient->user_id) {
                throw ValidationException::withMessages(['recipientUserId' => 'Người bàn giao và người nhận phải là hai nhân sự khác nhau.']);
            }
            if ((int) $profile->user_id === (int) $actor->id || $profile->nova_role === 'admin') {
                throw ValidationException::withMessages(['staffUserId' => 'Không thể khóa hoặc kết thúc hồ sơ Admin đang được bảo vệ.']);
            }
            if ($profile->status === 'ended') {
                throw ValidationException::withMessages(['status' => 'Hồ sơ đã ngừng hợp tác; cần quy trình tái ký riêng để mở lại.']);
            }
            if ($profile->status === $status) {
                throw ValidationException::withMessages(['status' => 'Nhân sự đã ở trạng thái được chọn.']);
            }
            if (NovaStaffRelationship::query()->where('manager_user_id', $profile->user_id)->where('status', 'active')->whereNull('effective_until')->exists()) {
                throw ValidationException::withMessages(['staffUserId' => 'Hãy chuyển nhân sự trực thuộc sang quản lý khác trước khi bàn giao hồ sơ này.']);
            }

            $recipientCanOwnListings = in_array($recipient->nova_role, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert'], true);
            $listingCount = NovaListingWorkflow::query()->where('owner_user_id', $profile->user_id)->count();
            if ($listingCount > 0 && ! $recipientCanOwnListings) {
                throw ValidationException::withMessages(['recipientUserId' => 'Người nhận cần có vai trò được phép tiếp nhận hồ sơ nguồn hàng.']);
            }

            $counts = ['customers' => 0, 'listings' => 0, 'tasks' => 0, 'notifications' => 0];
            $customers = Customer::query()->where('assigned_user_id', $profile->user_id)->lockForUpdate()->get();
            foreach ($customers as $customer) {
                $customer->forceFill(['assigned_user_id' => $recipient->user_id])->save();
                NovaAuditLog::query()->create([
                    'actor_user_id' => $actor->id, 'event' => 'staff.handover_customer',
                    'subject_type' => Customer::class, 'subject_id' => $customer->id, 'reason' => trim($reason),
                    'old_values' => ['assigned_user_id' => $profile->user_id],
                    'new_values' => ['assigned_user_id' => $recipient->user_id], 'created_at' => now(),
                ]);
                $counts['customers']++;
            }

            $workflows = NovaListingWorkflow::query()->where('owner_user_id', $profile->user_id)->lockForUpdate()->get();
            foreach ($workflows as $workflow) {
                $workflow->forceFill(['owner_user_id' => $recipient->user_id])->save();
                NovaAuditLog::query()->create([
                    'actor_user_id' => $actor->id, 'event' => 'staff.handover_listing',
                    'subject_type' => NovaListingWorkflow::class, 'subject_id' => $workflow->id, 'reason' => trim($reason),
                    'old_values' => ['owner_user_id' => $profile->user_id],
                    'new_values' => ['owner_user_id' => $recipient->user_id], 'created_at' => now(),
                ]);
                $counts['listings']++;
            }

            $tasks = NovaTask::query()->where('assignee_user_id', $profile->user_id)->whereIn('status', ['open', 'in_progress'])->lockForUpdate()->get();
            $taskIds = $tasks->modelKeys();
            foreach ($tasks as $task) {
                $task->forceFill(['assignee_user_id' => $recipient->user_id])->save();
                NovaAuditLog::query()->create([
                    'actor_user_id' => $actor->id, 'event' => 'staff.handover_task',
                    'subject_type' => NovaTask::class, 'subject_id' => $task->id, 'reason' => trim($reason),
                    'old_values' => ['assignee_user_id' => $profile->user_id],
                    'new_values' => ['assignee_user_id' => $recipient->user_id], 'created_at' => now(),
                ]);
                $counts['tasks']++;
            }
            if ($taskIds !== []) {
                $counts['notifications'] = NovaNotification::query()->whereIn('task_id', $taskIds)->whereNull('read_at')
                    ->update(['recipient_user_id' => $recipient->user_id, 'updated_at' => now()]);
            }

            $oldStatus = $profile->status;
            $profile->forceFill(['status' => $status])->save();
            if ($status === 'ended') $this->endActiveAssignments($profile->user_id);
            // A suspended/ended person is signed out everywhere at once instead of waiting for the next request check.
            $sessionsEnded = DB::table('sessions')->where('user_id', $profile->user_id)->delete();

            NovaAuditLog::query()->create([
                'actor_user_id' => $actor->id, 'event' => 'staff.handover_and_status_changed',
                'subject_type' => NovaStaffProfile::class, 'subject_id' => $profile->id, 'reason' => trim($reason),
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => $status, 'recipient_user_id' => $recipient->user_id, 'transferred' => $counts, 'sessions_ended' => $sessionsEnded],
                'created_at' => now(),
            ]);

            return $counts;
        });
    }

    public function transfer(User $actor, int $staffUserId, int $managerUserId, string $reason): NovaStaffRelationship
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $staffUserId, $managerUserId, $reason): NovaStaffRelationship {
            $profile = NovaStaffProfile::query()->where('user_id', $staffUserId)->lockForUpdate()->firstOrFail();
            $branch = $this->branchForRole($profile->nova_role);

            if (! in_array($profile->status, ['active', 'training'], true) || ! $branch || $staffUserId === $managerUserId) {
                throw ValidationException::withMessages(['manager_user_id' => 'Không thể chuyển nhân sự này vào nhánh đã chọn.']);
            }

            $manager = NovaStaffProfile::query()->where('user_id', $managerUserId)->where('status', 'active')->first();
            $expectedRole = $branch === 'ctv' ? 'team_lead_ctv' : 'team_lead_expert';
            if (! $manager || $manager->nova_role !== $expectedRole) {
                throw ValidationException::withMessages(['manager_user_id' => 'Chỉ chọn trưởng nhóm đang hoạt động trong cùng nhánh.']);
            }

            $oldAssignment = NovaStaffRelationship::query()
                ->where('staff_user_id', $staffUserId)
                ->where('branch', $branch)
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->lockForUpdate()
                ->first();

            if ((int) $oldAssignment?->manager_user_id === $managerUserId) {
                throw ValidationException::withMessages(['manager_user_id' => 'Nhân sự hiện đã thuộc trưởng nhóm này.']);
            }

            if ($oldAssignment) {
                $oldManagerId = $oldAssignment->manager_user_id;
                $oldAssignment->forceFill(['status' => 'ended', 'effective_until' => today()->subDay()])->save();
            } else {
                $oldManagerId = null;
            }

            $assignment = NovaStaffRelationship::query()->create([
                'staff_user_id' => $staffUserId,
                'manager_user_id' => $managerUserId,
                'branch' => $branch,
                'status' => 'active',
                'effective_from' => today(),
                'requested_by_user_id' => $actor->id,
                'approved_by_user_id' => $actor->id,
                'approved_at' => now(),
                'reason' => $reason,
            ]);

            $this->audit($actor, 'staff.manager_transferred', $assignment, ['manager_user_id' => $oldManagerId], [
                'staff_user_id' => $staffUserId,
                'manager_user_id' => $managerUserId,
                'branch' => $branch,
            ], $reason);

            return $assignment;
        });
    }

    private function resolveManager(User $actor, string $role, ?int $managerId, string $status): ?int
    {
        if (in_array($role, ['team_lead_ctv', 'team_lead_expert'], true)) {
            return $actor->id;
        }

        $branch = $this->branchForRole($role);
        if (! $branch) {
            return null;
        }

        if (! $managerId && $status === 'training') {
            return null;
        }

        $expectedRole = $branch === 'ctv' ? 'team_lead_ctv' : 'team_lead_expert';
        $manager = NovaStaffProfile::query()
            ->where('user_id', $managerId)
            ->where('nova_role', $expectedRole)
            ->where('status', 'active')
            ->first();

        if (! $manager) {
            throw ValidationException::withMessages(['manager_user_id' => 'Chọn trưởng nhóm đang hoạt động trong cùng nhánh.']);
        }

        return (int) $manager->user_id;
    }

    private function branchForRole(string $role): ?string
    {
        return match ($role) {
            'team_lead_ctv', 'ctv' => 'ctv',
            'team_lead_expert', 'expert' => 'expert',
            default => null,
        };
    }

    private function endActiveAssignments(int $staffUserId): void
    {
        NovaStaffRelationship::query()
            ->where('staff_user_id', $staffUserId)
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->update(['status' => 'ended', 'effective_until' => today(), 'updated_at' => now()]);
    }

    private function assertAdmin(User $actor): void
    {
        if (! $actor->hasNovaRole(['admin']) || ! $actor->hasVerifiedNovaSession()) {
            throw new AuthorizationException('Chỉ Admin NOVA đã xác minh mới được quản trị nhân sự.');
        }
    }

    private function audit(User $actor, string $event, NovaStaffProfile|NovaStaffRelationship $subject, ?array $old, array $new, ?string $reason = null): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'event' => $event,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'reason' => $reason,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
