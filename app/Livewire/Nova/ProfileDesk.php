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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $newPassword_confirmation = '';
    public string $passwordMessage = '';
    public string $sessionMessage = '';
    public string $sessionError = '';

    public function mount(): void
    {
        $this->authorizeStaff();
        if (auth()->user()->mustChangeNovaPassword()) $this->tab = 'password';
    }

    public function setTab(string $tab): void
    {
        $this->authorizeStaff();
        abort_unless(in_array($tab, ['info', 'activity', 'access', 'sessions', 'password', 'kpi'], true) && ($tab !== 'kpi' || app(\App\Services\NovaDemoRules::class)->enabled()), 404);
        $this->tab = $tab;
        $this->sessionMessage = '';
        $this->sessionError = '';
        $this->passwordMessage = '';
        $this->reset(['currentPassword', 'newPassword', 'newPassword_confirmation']);
        $this->resetValidation();
    }

    /** Self-service password change: needs the current password, then signs every other device out. */
    public function changePassword(NovaSessionService $sessions): void
    {
        $this->authorizeStaff();
        $this->passwordMessage = '';
        $user = auth()->user();
        $key = 'nova-pwchange:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('currentPassword', 'Bạn đã thử quá nhiều lần. Vui lòng chờ ít phút rồi thử lại.');
            return;
        }
        $staffCode = (string) $user->novaStaffProfile?->staff_code;
        $this->validate([
            'currentPassword' => ['required', 'string', 'max:255'],
            'newPassword' => ['required', 'string', 'min:12', 'max:255', 'confirmed', 'different:currentPassword',
                function (string $attribute, mixed $value, \Closure $fail) use ($staffCode): void {
                    $lower = mb_strtolower((string) $value);
                    if ($staffCode !== '' && str_contains($lower, mb_strtolower($staffCode))) $fail('Mật khẩu không được chứa mã nhân sự của bạn.');
                    if (preg_match('/^(.)\1+$/u', (string) $value) || in_array($lower, ['password1234', 'matkhau12345', 'novaliving123', '123456789012'], true)) $fail('Mật khẩu quá dễ đoán, vui lòng chọn mật khẩu khác.');
                }],
        ], [
            'currentPassword.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'newPassword.required' => 'Vui lòng nhập mật khẩu mới.',
            'newPassword.min' => 'Mật khẩu mới cần ít nhất 12 ký tự.',
            'newPassword.confirmed' => 'Hai lần nhập mật khẩu mới không trùng nhau.',
            'newPassword.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);
        RateLimiter::hit($key, 600);
        if (! Hash::check($this->currentPassword, (string) $user->password)) {
            $this->addError('currentPassword', 'Mật khẩu hiện tại không đúng.');
            return;
        }
        RateLimiter::clear($key);
        $wasForced = $user->mustChangeNovaPassword();
        $user->forceFill(['password' => $this->newPassword])->save();
        $user->novaStaffProfile?->forceFill(['password_change_required_at' => null])->save();
        $signedOut = $sessions->revokeOthers($user, session()->getId());
        \App\Models\NovaAuditLog::query()->create([
            'actor_user_id' => $user->id, 'event' => 'auth.password_changed', 'subject_type' => \App\Models\User::class, 'subject_id' => $user->id,
            'new_values' => ['other_sessions_signed_out' => $signedOut, 'was_required' => $wasForced], 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(), 'created_at' => now(),
        ]);
        $this->reset(['currentPassword', 'newPassword', 'newPassword_confirmation']);
        $this->passwordMessage = ($wasForced ? 'Đã đổi mật khẩu. Bạn có thể dùng đầy đủ NOVA ngay bây giờ.' : 'Đã đổi mật khẩu.') . ($signedOut > 0 ? " {$signedOut} thiết bị khác đã bị đăng xuất." : '');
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

    /** Fake KPI and commission estimate (config/nova_demo.php). Read-only; nothing here is stored or paid. */
    private function kpiData(\App\Services\NovaDemoRules $demo, $user, string $role): array
    {
        $id = (int) $user->id;
        $monthStart = now()->startOfMonth();
        $admittedMonth = RealEstateListing::query()->novaInventory()->whereHas('novaWorkflow', fn ($q) => $q->where('source_user_id', $id)->where('approved_at', '>=', $monthStart))->count();
        $salesQuery = \App\Models\RealEstateListingSale::query()->with('listing:id,code,title')
            ->whereHas('listing', fn ($l) => $l->novaInventory())
            ->where(fn ($q) => $q->where('sold_by_user_id', $id)->orWhereHas('listing.novaWorkflow', fn ($w) => $w->where('source_user_id', $id)));
        $closedMonth = (clone $salesQuery)->where('sold_at', '>=', $monthStart)->where('sold_by_user_id', $id)->count();
        $sourceIds = \App\Models\NovaListingWorkflow::query()->where('source_user_id', $id)->pluck('listing_id')->all();

        $rows = (clone $salesQuery)->orderByDesc('sold_at')->limit(30)->get()->map(function ($sale) use ($demo, $id, $sourceIds) {
            $price = (float) $sale->actual_price;
            $parts = [];
            if (in_array((int) $sale->listing_id, $sourceIds, true)) $parts[] = ['Người lấy nguồn', $demo->sharePercent('source')];
            if ((int) $sale->sold_by_user_id === $id) $parts[] = ['Người chốt giao dịch', $demo->sharePercent('seller')];
            $mine = collect($parts)->sum(fn ($p) => $demo->commission($price) * $p[1] / 100);
            return ['code' => $sale->listing?->code, 'title' => $sale->listing?->title ?: $sale->project_name, 'price' => $price, 'sold_at' => $sale->sold_at,
                'roles' => collect($parts)->map(fn ($p) => $p[0] . ' ' . rtrim(rtrim(number_format($p[1], 2), '0'), '.') . '%')->implode(' + '), 'amount' => round($mine)];
        });
        $monthTotal = $rows->filter(fn ($r) => $r['sold_at'] && $r['sold_at']->gte($monthStart))->sum('amount');

        $consultant = $role === 'consultant';
        return [
            'metric' => $consultant ? 'Giao dịch đã chốt trong tháng' : 'Sản phẩm vào kho trong tháng',
            'value' => $consultant ? $closedMonth : $admittedMonth,
            'target' => $demo->kpiTarget($role),
            'rows' => $rows, 'month_total' => $monthTotal, 'all_total' => $rows->sum('amount'),
        ];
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

        $demo = app(\App\Services\NovaDemoRules::class);
        $kpi = $this->tab === 'kpi' && $demo->enabled() ? $this->kpiData($demo, $user, $profile->nova_role) : null;
        $sessions = $this->tab === 'sessions' ? app(NovaSessionService::class)->listFor($user, session()->getId()) : collect();

        return view('livewire.nova.profile-desk', [
            'sessions' => $sessions, 'kpi' => $kpi, 'demoEnabled' => $demo->enabled(),
            'user' => $user, 'profile' => $profile, 'relationship' => $relationship, 'stats' => $stats,
            'activity' => $activity, 'grants' => $grants,
            'roleLabel' => self::ROLE_LABELS[$profile->nova_role] ?? $profile->nova_role,
            'roleScope' => self::ROLE_SCOPES[$profile->nova_role] ?? '',
            'eventLabels' => self::EVENT_LABELS,
        ])->layout('components.layouts.nova', ['title' => 'Hồ sơ cá nhân']);
    }
}
