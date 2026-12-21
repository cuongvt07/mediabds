<?php

namespace App\Livewire\Nova;

use App\Models\NovaStaffProfile;
use App\Models\NovaStaffRelationship;
use App\Services\NovaStaffManagementService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class StaffManagement extends Component
{
    public string $tab = 'management';

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public ?int $selectedManagerId = null;

    public bool $showTransferModal = false;

    public ?int $transferStaffUserId = null;

    public ?int $newManagerUserId = null;

    public string $transferReason = '';

    public bool $showHandoverModal = false;

    public ?int $handoverStaffUserId = null;

    public ?int $handoverRecipientUserId = null;

    public string $handoverTargetStatus = 'suspended';

    public string $handoverReason = '';

    public bool $showPasswordModal = false;

    public ?int $passwordStaffUserId = null;

    public string $passwordReason = '';

    public string $actionError = '';

    public function render()
    {
        $profiles = NovaStaffProfile::query()
            ->with(['user.novaManagementAssignments.manager', 'recruiter'])
            ->orderByRaw("CASE WHEN nova_role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('staff_code')
            ->get();

        $filteredProfiles = $profiles->filter(function (NovaStaffProfile $profile): bool {
            if ($this->roleFilter !== '' && $profile->nova_role !== $this->roleFilter) return false;
            if ($this->statusFilter !== '' && $profile->status !== $this->statusFilter) return false;
            if (trim($this->search) === '') return true;

            $needle = mb_strtolower(trim($this->search));
            return str_contains(mb_strtolower((string) $profile->staff_code), $needle)
                || str_contains(mb_strtolower((string) $profile->user?->name), $needle)
                || str_contains(mb_strtolower((string) $profile->user?->phone), $needle);
        })->values();

        $assignments = NovaStaffRelationship::query()
            ->with(['staff', 'staffProfile', 'manager'])
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->get()
            ->groupBy('manager_user_id');

        $childrenByRecruiter = $profiles->filter(fn (NovaStaffProfile $profile) => $profile->recruiter_user_id)
            ->groupBy('recruiter_user_id');

        $roots = $profiles->filter(fn (NovaStaffProfile $profile) => ! $profile->recruiter_user_id)->values();
        $visibleRecruitmentIds = collect();
        foreach ($profiles as $profile) {
            if ($this->statusFilter !== '' && $profile->status !== $this->statusFilter) continue;
            $current = $profile;
            while ($current && ! $visibleRecruitmentIds->contains((int) $current->user_id)) {
                $visibleRecruitmentIds->push((int) $current->user_id);
                $current = $current->recruiter_user_id ? $profiles->firstWhere('user_id', $current->recruiter_user_id) : null;
            }
        }
        $filteredRecruitmentRoots = $roots->whereIn('user_id', $visibleRecruitmentIds)->values();
        $filteredRecruitmentChildren = $childrenByRecruiter
            ->map(fn ($children) => $children->whereIn('user_id', $visibleRecruitmentIds)->values())
            ->filter(fn ($children) => $children->isNotEmpty());

        $teamLeads = $profiles->filter(fn (NovaStaffProfile $profile) =>
            ($this->statusFilter === '' ? $profile->status === 'active' : $profile->status === $this->statusFilter)
                && in_array($profile->nova_role, ['team_lead_ctv', 'team_lead_expert'], true)
        )->values();
        $activeTeamLeads = $profiles->filter(fn (NovaStaffProfile $profile) =>
            $profile->status === 'active' && in_array($profile->nova_role, ['team_lead_ctv', 'team_lead_expert'], true)
        )->values();

        return view('livewire.nova.staff-management', [
            'profiles' => $profiles,
            'filteredProfiles' => $filteredProfiles,
            'assignments' => $assignments,
            'recruitmentRoots' => $filteredRecruitmentRoots,
            'childrenByRecruiter' => $filteredRecruitmentChildren,
            'teamLeads' => $teamLeads,
            'activeTeamLeads' => $activeTeamLeads,
            'activeProfiles' => $profiles->where('status', 'active')->values(),
            'roleLabels' => $this->roleLabels(),
            'statusLabels' => $this->statusLabels(),
            'statusCounts' => $profiles->countBy('status'),
        ])->layout('components.layouts.nova', ['title' => 'Quản trị nhân sự']);
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, ['management', 'recruitment', 'list'], true)) {
            $this->tab = $tab;
            $this->actionError = '';
        }
    }

    public function clearStaffFilters(): void
    {
        $this->reset(['search', 'roleFilter', 'statusFilter']);
        $this->selectedManagerId = null;
    }

    public function updatedStatusFilter(): void { $this->selectedManagerId = null; }

    public function showDirectReports(int $managerUserId): void
    {
        $this->selectedManagerId = $this->selectedManagerId === $managerUserId ? null : $managerUserId;
    }

    public function openTransfer(int $staffUserId): void
    {
        $staff = NovaStaffProfile::query()->where('user_id', $staffUserId)->firstOrFail();
        abort_unless(in_array($staff->nova_role, ['ctv', 'expert'], true) && in_array($staff->status, ['active', 'training'], true), 403);

        $this->transferStaffUserId = $staffUserId;
        $this->newManagerUserId = null;
        $this->transferReason = '';
        $this->actionError = '';
        $this->showTransferModal = true;
    }

    public function saveTransfer(NovaStaffManagementService $service): void
    {
        $this->validate([
            'transferStaffUserId' => ['required', 'integer', 'exists:users,id'],
            'newManagerUserId' => ['required', 'integer', 'exists:users,id'],
            'transferReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $service->transfer(auth()->user(), $this->transferStaffUserId, $this->newManagerUserId, trim($this->transferReason));
        } catch (ValidationException $exception) {
            $this->actionError = $exception->validator->errors()->first();
            return;
        }

        $this->showTransferModal = false;
        $this->reset(['transferStaffUserId', 'newManagerUserId', 'transferReason']);
        session()->flash('nova_success', 'Đã chuyển quản lý và lưu lịch sử điều chuyển.');
    }

    public function changeStatus(int $staffUserId, string $status, NovaStaffManagementService $service): void
    {
        try {
            $service->changeStatus(auth()->user(), $staffUserId, $status);
            session()->flash('nova_success', 'Đã cập nhật trạng thái nhân sự.');
        } catch (ValidationException $exception) {
            $this->actionError = $exception->validator->errors()->first();
        }
    }

    public function openPasswordRequirement(int $staffUserId): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
        $profile = NovaStaffProfile::query()->where('user_id', $staffUserId)->firstOrFail();
        abort_unless($profile->user_id !== auth()->id() && in_array($profile->status, ['active', 'training', 'suspended'], true) && ! $profile->password_change_required_at, 403);
        $this->passwordStaffUserId = $staffUserId;
        $this->passwordReason = '';
        $this->actionError = '';
        $this->resetValidation();
        $this->showPasswordModal = true;
    }

    public function savePasswordRequirement(NovaStaffManagementService $service): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
        abort_unless($this->passwordStaffUserId, 404);
        try {
            $service->requirePasswordChange(auth()->user(), $this->passwordStaffUserId, $this->passwordReason);
        } catch (ValidationException $exception) {
            $this->actionError = $exception->validator->errors()->first();
            return;
        }

        $this->showPasswordModal = false;
        $this->reset(['passwordStaffUserId', 'passwordReason']);
        session()->flash('nova_success', 'Đã yêu cầu đổi mật khẩu. Nhân sự sẽ phải đặt mật khẩu mới ở lần tải trang tiếp theo và nhận thông báo.');
    }

    public function openHandover(int $staffUserId): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
        $profile = NovaStaffProfile::query()->where('user_id', $staffUserId)->firstOrFail();
        abort_unless($profile->nova_role !== 'admin' && $profile->user_id !== auth()->id() && $profile->status !== 'ended', 403);
        $this->handoverStaffUserId = $staffUserId;
        $this->handoverRecipientUserId = null;
        $this->handoverTargetStatus = 'suspended';
        $this->handoverReason = '';
        $this->actionError = '';
        $this->resetValidation();
        $this->showHandoverModal = true;
    }

    public function saveHandover(NovaStaffManagementService $service): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
        $this->validate([
            'handoverStaffUserId' => ['required', 'integer', 'exists:users,id'],
            'handoverRecipientUserId' => ['required', 'integer', 'exists:users,id'],
            'handoverTargetStatus' => ['required', 'in:suspended,ended'],
            'handoverReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $counts = $service->handoverAndChangeStatus(
                auth()->user(),
                $this->handoverStaffUserId,
                $this->handoverRecipientUserId,
                $this->handoverTargetStatus,
                trim($this->handoverReason)
            );
        } catch (ValidationException $exception) {
            $this->actionError = $exception->validator->errors()->first();
            return;
        }

        $targetLabel = $this->handoverTargetStatus === 'ended' ? 'ngừng hợp tác' : 'tạm khóa';
        $this->showHandoverModal = false;
        $this->reset(['handoverStaffUserId', 'handoverRecipientUserId', 'handoverReason']);
        session()->flash('nova_success', "Đã bàn giao {$counts['customers']} khách, {$counts['listings']} hồ sơ nguồn và {$counts['tasks']} công việc; nhân sự đã được {$targetLabel}.");
    }

    public function roleLabels(): array
    {
        return [
            'admin' => 'ADMIN',
            'team_lead_ctv' => 'TP CTV',
            'ctv' => 'CTV',
            'team_lead_expert' => 'TP CG',
            'expert' => 'CG',
            'consultant' => 'Nhân viên tư vấn',
        ];
    }

    public function statusLabels(): array
    {
        return [
            'pending_approval' => 'Chờ duyệt',
            'training' => 'Đào tạo',
            'active' => 'Đang hoạt động',
            'suspended' => 'Tạm khóa',
            'ended' => 'Ngừng hợp tác',
        ];
    }
}
