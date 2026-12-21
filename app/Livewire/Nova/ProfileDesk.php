<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use App\Models\RealEstateListing;
use App\Services\NovaSessionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** The signed-in staff member's own profile: identity, personal activity counters, recent actions and access. */
class ProfileDesk extends Component
{
    public const ROLE_LABELS = [
        'admin' => 'Quản trị viên', 'team_lead_ctv' => 'Trưởng nhóm CTV', 'ctv' => 'Cộng tác viên',
        'team_lead_expert' => 'Trưởng nhóm chuyên gia', 'expert' => 'Chuyên gia', 'consultant' => 'Nhân viên tư vấn',
    ];
    public const ROLE_SCOPES = [
        'admin' => 'Toàn bộ dữ liệu vận hành. Thông tin chủ nhà vẫn được ghi nhật ký mỗi lần xem.',
        'team_lead_ctv' => 'Dữ liệu của bạn và các CTV trực tiếp trong nhóm.',
        'ctv' => 'Nguồn hàng và khách hàng do bạn nộp hoặc được giao.',
        'team_lead_expert' => 'Dữ liệu của bạn và các chuyên gia trực tiếp trong nhóm; duyệt định giá độc lập.',
        'expert' => 'Nguồn hàng và định giá được giao; không tự duyệt đề xuất của mình.',
        'consultant' => 'Khách hàng và sản phẩm đã duyệt trong kho được giao.',
    ];
    public const EVENT_LABELS = [
        'auth.login.succeeded' => 'Đăng nhập NOVA', 'listing.intake_started' => 'Tiếp nhận nguồn hàng',
        'listing.information_resubmitted' => 'Gửi lại thông tin nguồn hàng', 'listing.inventory_viewed' => 'Xem chi tiết sản phẩm trong kho',
        'listing.change_requested' => 'Đề xuất chỉnh sửa sản phẩm', 'crm.need_saved' => 'Lưu nhu cầu khách hàng',
        'crm.appointment_scheduled' => 'Tạo lịch hẹn khách hàng', 'crm.customer_profile_viewed' => 'Xem hồ sơ khách hàng',
        'crm.match_confirmed' => 'Xác nhận sản phẩm phù hợp', 'task.created' => 'Tạo công việc',
        'task.status_changed' => 'Cập nhật trạng thái công việc', 'marketing.draft_created' => 'Tạo nội dung marketing nháp',
        'access.requested' => 'Xin quyền xem thông tin chủ nhà', 'access.contact_viewed' => 'Xem thông tin liên hệ chủ nhà',
        'access.cancelled' => 'Hủy yêu cầu xem thông tin chủ nhà',
    ];

    public string $tab = 'info';
    public string $sessionMessage = '';
    public string $sessionError = '';

    public function mount(): void { $this->authorizeStaff(); }

    public function setTab(string $tab): void
    {
        $this->authorizeStaff();
        abort_unless(in_array($tab, ['info', 'activity', 'access', 'sessions'], true), 404);
        $this->tab = $tab;
        $this->sessionMessage = '';
        $this->sessionError = '';
    }

    public function revokeSession(string $handle, NovaSessionService $service): void
    {
        $this->authorizeStaff();
        $this->sessionMessage = $this->sessionError = '';
        try {
            $service->revoke(auth()->user(), (int) auth()->id(), $handle, session()->getId());
            $this->sessionMessage = 'Đã đăng xuất thiết bị đó.';
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->sessionError = collect($e->errors())->flatten()->first(); }
    }

    public function revokeOtherSessions(NovaSessionService $service): void
    {
        $this->authorizeStaff();
        $count = $service->revokeOthers(auth()->user(), session()->getId());
        $this->sessionError = '';
        $this->sessionMessage = $count > 0 ? "Đã đăng xuất {$count} thiết bị khác." : 'Không có thiết bị nào khác đang đăng nhập.';
    }

    private function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->hasActiveNovaProfile() && auth()->user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeStaff();
        $user = auth()->user()->loadMissing('novaStaffProfile');
        $profile = $user->novaStaffProfile;
        $id = (int) $user->id;

        $relationship = NovaStaffRelationship::query()->with('manager:id,name')->where('staff_user_id', $id)
            ->where('status', 'active')->whereNull('effective_until')->latest('id')->first();

        $stats = [
            'submitted' => NovaListingWorkflow::query()->where('source_user_id', $id)->count(),
            'admitted' => RealEstateListing::query()->novaInventory()->whereHas('novaWorkflow', fn ($q) => $q->where('source_user_id', $id))->count(),
            'customers' => Customer::query()->where('assigned_user_id', $id)->count(),
            'openTasks' => NovaTask::query()->where('assignee_user_id', $id)->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        $activity = $this->tab === 'activity'
            ? NovaAuditLog::query()->where('actor_user_id', $id)->orderByDesc('id')->limit(25)->get(['id', 'event', 'created_at', 'reason'])
            : collect();
        $grants = $this->tab === 'access'
            ? NovaAccessRequest::query()->with('listing:id,code,title')->where('requester_id', $id)->orderByDesc('id')->limit(15)->get()
            : collect();

        $sessions = $this->tab === 'sessions' ? app(NovaSessionService::class)->listFor($user, session()->getId()) : collect();

        return view('livewire.nova.profile-desk', [
            'sessions' => $sessions,
            'user' => $user, 'profile' => $profile, 'relationship' => $relationship, 'stats' => $stats,
            'activity' => $activity, 'grants' => $grants,
            'roleLabel' => self::ROLE_LABELS[$profile->nova_role] ?? $profile->nova_role,
            'roleScope' => self::ROLE_SCOPES[$profile->nova_role] ?? '',
            'eventLabels' => self::EVENT_LABELS,
        ])->layout('components.layouts.nova', ['title' => 'Hồ sơ cá nhân']);
    }
}
