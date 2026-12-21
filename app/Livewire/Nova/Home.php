<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaListingChangeRequest;
use App\Models\NovaListingWorkflow;
use App\Models\NovaTask;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * Desktop dashboard. Numbers are the signed-in person's own (Admin sees the whole system).
 * The role panel is informational: only Admin may preview another role's shortcuts, and a preview never changes permissions or data scope.
 */
class Home extends Component
{
    public const ROLE_TILES = [
        'ctv' => 'Cộng tác viên', 'expert' => 'Chuyên gia', 'team_lead_ctv' => 'Trưởng nhóm CTV',
        'team_lead_expert' => 'Trưởng nhóm CG', 'consultant' => 'Tư vấn', 'admin' => 'Quản trị',
    ];
    private const PERIODS = ['7' => '7 ngày qua', '30' => '30 ngày qua', '90' => '90 ngày qua', '365' => '12 tháng qua'];
    private const SHORTCUTS = [
        'ctv' => [['Nguồn của tôi', 'nova.listings', 'icon-nguon-hang'], ['Khách hàng của tôi', 'nova.customers', 'icon-crm-khach-hang'], ['Ghép khách', 'nova.matches', 'icon-ghep-khach'], ['Kho bất động sản', 'nova.inventory', 'icon-kho-bds'], ['Công việc', 'nova.tasks', 'icon-cong-viec-lich'], ['Hồ sơ cá nhân', 'nova.profile', 'icon-nhan-su']],
        'consultant' => [['Khách hàng', 'nova.customers', 'icon-crm-khach-hang'], ['Ghép khách', 'nova.matches', 'icon-ghep-khach'], ['Kho bất động sản', 'nova.inventory', 'icon-kho-bds'], ['Marketing', 'nova.marketing', 'icon-hoa-hong-tai-chinh'], ['Công việc', 'nova.tasks', 'icon-cong-viec-lich'], ['Hồ sơ cá nhân', 'nova.profile', 'icon-nhan-su']],
        'expert' => [['Xác minh nguồn', 'nova.listings', 'icon-nguon-hang'], ['Định giá', 'nova.valuations', 'icon-dinh-gia'], ['Kho bất động sản', 'nova.inventory', 'icon-kho-bds'], ['Công việc', 'nova.tasks', 'icon-cong-viec-lich'], ['Báo cáo', 'nova.reports', 'icon-bao-cao'], ['Hồ sơ cá nhân', 'nova.profile', 'icon-nhan-su']],
        'team_lead_ctv' => [['Nguồn hàng', 'nova.listings', 'icon-nguon-hang'], ['Đội nhóm', 'nova.team', 'icon-to-chuc-mang-luoi'], ['Khách hàng', 'nova.customers', 'icon-crm-khach-hang'], ['Báo cáo', 'nova.reports', 'icon-bao-cao'], ['Công việc', 'nova.tasks', 'icon-cong-viec-lich'], ['Kho bất động sản', 'nova.inventory', 'icon-kho-bds']],
        'team_lead_expert' => [['Định giá', 'nova.valuations', 'icon-dinh-gia'], ['Nguồn hàng', 'nova.listings', 'icon-nguon-hang'], ['Đội nhóm', 'nova.team', 'icon-to-chuc-mang-luoi'], ['Báo cáo', 'nova.reports', 'icon-bao-cao'], ['Công việc', 'nova.tasks', 'icon-cong-viec-lich'], ['Kho bất động sản', 'nova.inventory', 'icon-kho-bds']],
        'admin' => [['Trung tâm bảo mật', 'nova.security', 'icon-bao-mat'], ['Nhật ký kiểm toán', 'nova.audit', 'icon-bao-cao'], ['Nhân sự', 'nova.staff', 'icon-nhan-su'], ['Định giá', 'nova.valuations', 'icon-dinh-gia'], ['Nguồn hàng', 'nova.listings', 'icon-nguon-hang'], ['Báo cáo', 'nova.reports', 'icon-bao-cao']],
    ];

    public string $period = '7';
    public ?string $previewRole = null;

    public function setPreviewRole(string $role): void
    {
        $this->authorizeStaff();
        abort_unless(auth()->user()->hasNovaRole(['admin']) && array_key_exists($role, self::ROLE_TILES), 403);
        $this->previewRole = $role === auth()->user()->novaStaffProfile->nova_role ? null : $role;
    }

    public function clearPreview(): void
    {
        $this->previewRole = null;
    }

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, self::PERIODS)) $this->period = '7';
    }

    private function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->hasActiveNovaProfile() && auth()->user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeStaff();
        if (! array_key_exists($this->period, self::PERIODS)) $this->period = '7';
        $user = auth()->user()->loadMissing('novaStaffProfile');
        $id = (int) $user->id;
        $role = $user->novaStaffProfile->nova_role;
        $isAdmin = $role === 'admin';
        if (! $isAdmin) $this->previewRole = null;

        $days = (int) $this->period;
        $since = CarbonImmutable::now()->startOfDay()->subDays($days - 1);
        $workflows = fn () => NovaListingWorkflow::query()->when(! $isAdmin, fn ($q) => $q->where('source_user_id', $id));
        $customers = fn () => Customer::query()->when(! $isAdmin, fn ($q) => $q->where('assigned_user_id', $id));
        $tasks = fn () => NovaTask::query()->when(! $isAdmin, fn ($q) => $q->where('assignee_user_id', $id))->whereIn('status', ['open', 'in_progress']);

        // The previous window has the same length and ends where the current one starts.
        $prevSince = $since->subDays($days);
        $submittedNow = $workflows()->where('submitted_at', '>=', $since)->count();
        $submittedPrev = $workflows()->where('submitted_at', '>=', $prevSince)->where('submitted_at', '<', $since)->count();
        $approvedNow = $workflows()->where('approved_at', '>=', $since)->count();
        $approvedPrev = $workflows()->where('approved_at', '>=', $prevSince)->where('approved_at', '<', $since)->count();

        $cards = [
            ['Nguồn đã nộp', $submittedNow, 'bg-emerald-50 border-emerald-100 text-emerald-700', 'icon-nguon-hang', 'trong kỳ', $submittedNow - $submittedPrev],
            ['Đã duyệt vào kho', $approvedNow, 'bg-sky-50 border-sky-100 text-sky-700', 'icon-kho-bds', 'trong kỳ', $approvedNow - $approvedPrev],
            ['Khách hàng', $customers()->count(), 'bg-amber-50 border-amber-100 text-amber-700', 'icon-crm-khach-hang', 'đang phụ trách', null],
            ['Công việc đang mở', $tasks()->count(), 'bg-violet-50 border-violet-100 text-violet-700', 'icon-cong-viec-lich', 'cần hoàn thành', null],
        ];

        $todo = collect([
            ['nguồn cần bổ sung hồ sơ', $workflows()->where('status', 'needs_information')->count(), 'nova.listings'],
            ['công việc quá hạn', $tasks()->where('due_at', '<', now())->count(), 'nova.tasks'],
            ['nguồn chờ xác minh', $user->hasNovaRole(['expert', 'team_lead_expert', 'admin']) ? NovaListingWorkflow::query()->where('status', 'pending_verification')->count() : 0, 'nova.listings'],
            ['nguồn chờ Admin duyệt', $isAdmin ? NovaListingWorkflow::query()->where('status', 'pending_approval')->count() : 0, 'nova.listings'],
            ['yêu cầu xem thông tin chủ nhà chờ duyệt', $isAdmin ? NovaAccessRequest::query()->where('status', 'pending')->count() : 0, 'nova.security'],
            ['đề xuất chỉnh sửa sản phẩm chờ duyệt', $isAdmin ? NovaListingChangeRequest::query()->where('status', 'pending')->count() : 0, 'nova.inventory'],
        ])->filter(fn ($row) => $row[1] > 0)->values();

        // Chart buckets: daily for 7 days, otherwise six equal buckets.
        $bucketCount = $days === 7 ? 7 : ($days === 365 ? 12 : 6);
        $bucketDays = intdiv($days, $bucketCount);
        $submitted = $workflows()->where('submitted_at', '>=', $since)->pluck('submitted_at');
        $newCustomers = $customers()->where('created_at', '>=', $since)->pluck('created_at');
        $chart = [];
        for ($i = 0; $i < $bucketCount; $i++) {
            $from = $since->addDays($i * $bucketDays);
            $to = $i === $bucketCount - 1 ? $since->addDays($days) : $from->addDays($bucketDays);
            $chart[] = [
                'label' => $bucketDays === 1 ? $from->format('d/m') : $from->format('d/m'),
                'sources' => $submitted->filter(fn ($at) => $at >= $from && $at < $to)->count(),
                'customers' => $newCustomers->filter(fn ($at) => $at >= $from && $at < $to)->count(),
            ];
        }
        $chartMax = max(1, collect($chart)->max(fn ($b) => max($b['sources'], $b['customers'])));

        $activity = NovaAuditLog::query()->where('actor_user_id', $id)->whereIn('event', array_keys(ProfileDesk::EVENT_LABELS))
            ->where('event', '!=', 'listing.inventory_viewed')->orderByDesc('id')->limit(5)->get(['id', 'event', 'created_at']);

        $shownRole = $this->previewRole ?? $role;

        return view('livewire.nova.home', [
            'role' => $role, 'shownRole' => $shownRole, 'isAdmin' => $isAdmin,
            'roleTiles' => self::ROLE_TILES, 'shortcuts' => self::SHORTCUTS[$shownRole] ?? [],
            'periods' => self::PERIODS, 'cards' => $cards, 'todo' => $todo,
            'chart' => $chart, 'chartMax' => $chartMax, 'activity' => $activity,
            'eventLabels' => ProfileDesk::EVENT_LABELS,
            'roleLabel' => ProfileDesk::ROLE_LABELS[$role] ?? $role,
            'roleScope' => ProfileDesk::ROLE_SCOPES[$role] ?? '',
        ])->layout('components.layouts.nova', ['title' => 'Tổng quan']);
    }
}
