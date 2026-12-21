<?php

namespace App\Livewire\Nova;

use App\Models\NovaAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class AuditDesk extends Component
{
    use WithPagination;

    public string $eventFilter = '';
    public string $eventGroup = '';
    public string $actorSearch = '';
    public string $subjectSearch = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $resultFilter = '';
    public bool $filtersApplied = false;
    private const EXPORT_LIMIT = 5000;

    public function mount(): void { $this->authorizeAdmin(); }

    public function applyFilters(): void
    {
        $this->authorizeAdmin();
        $this->validate([
            'eventFilter' => ['nullable', 'string', 'max:80'],
            'eventGroup' => ['nullable', 'in:handover,other'],
            'actorSearch' => ['nullable', 'string', 'max:120'],
            'subjectSearch' => ['nullable', 'string', 'max:120'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d'],
            'resultFilter' => ['nullable', 'in:blocked,normal'],
        ]);
        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateTo < $this->dateFrom) {
            $this->addError('dateTo', 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.');
            return;
        }
        $this->filtersApplied = true;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->authorizeAdmin();
        $this->reset(['eventFilter', 'eventGroup', 'actorSearch', 'subjectSearch', 'dateFrom', 'dateTo', 'resultFilter', 'filtersApplied']);
        $this->resetPage();
        $this->resetValidation();
    }

    /** The rows matching the filters last applied; shared by the list and the CSV export. */
    private function filteredQuery(): Builder
    {
        $query = NovaAuditLog::query()->with('actor');
        if ($this->filtersApplied) {
            if ($this->eventFilter !== '') $query->where('event', $this->eventFilter);
            if ($this->eventGroup === 'handover') $query->whereIn('event', ['staff.handover_customer', 'staff.handover_listing', 'staff.handover_task', 'staff.handover_and_status_changed']);
            if ($this->eventGroup === 'other') $query->whereNotIn('event', ['staff.handover_customer', 'staff.handover_listing', 'staff.handover_task', 'staff.handover_and_status_changed']);
            // "Blocked" = anything the system refused, throttled, locked or rejected; useful when tracing an abuse attempt.
            $blocked = fn (Builder $q) => $q->where('event', 'like', '%denied%')->orWhere('event', 'like', '%failed%')->orWhere('event', 'like', '%locked%')
                ->orWhere('event', 'like', '%rate_limited%')->orWhere('event', 'like', '%rejected%');
            if ($this->resultFilter === 'blocked') $query->where($blocked);
            if ($this->resultFilter === 'normal') $query->whereNot($blocked);
            if ($this->dateFrom !== '') $query->whereDate('created_at', '>=', $this->dateFrom);
            if ($this->dateTo !== '') $query->whereDate('created_at', '<=', $this->dateTo);
            if (trim($this->actorSearch) !== '') {
                $name = '%' . trim($this->actorSearch) . '%';
                $query->whereHas('actor', fn (Builder $actor) => $actor->where('name', 'like', $name));
            }
            if (trim($this->subjectSearch) !== '') {
                $subject = trim($this->subjectSearch);
                $query->where(fn (Builder $target) => $target->where('subject_type', 'like', '%' . $subject . '%')
                    ->when(ctype_digit($subject), fn (Builder $numeric) => $numeric->orWhere('subject_id', (int) $subject)));
            }
        }
        return $query;
    }

    /** Streams the filtered rows as CSV (no before/after payloads, which may hold personal data). Admin only, capped and audited. */
    public function exportCsv()
    {
        $this->authorizeAdmin();
        $rows = $this->filteredQuery()->orderByDesc('created_at')->orderByDesc('id')->limit(self::EXPORT_LIMIT)->get();
        NovaAuditLog::query()->create([
            'actor_user_id' => Auth::id(), 'event' => 'audit.exported', 'new_values' => ['rows' => $rows->count(), 'filters_applied' => $this->filtersApplied, 'event' => $this->eventFilter, 'result' => $this->resultFilter, 'from' => $this->dateFrom, 'to' => $this->dateTo],
            'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(), 'created_at' => now(),
        ]);
        // A cell starting with = + - @ would run as a formula in a spreadsheet.
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

        return response()->streamDownload(function () use ($rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Thời gian', 'Sự kiện', 'Người thực hiện', 'Đối tượng', 'Mã đối tượng', 'Lý do', 'IP']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->created_at?->format('Y-m-d H:i:s'), $safe($row->event), $safe($row->actor?->name ?? ''), $safe(class_basename((string) $row->subject_type)), $row->subject_id, $safe($row->reason ?? ''), $row->ip_address]);
            }
            fclose($out);
        }, 'nhat-ky-kiem-toan-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin']) && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeAdmin();

        $query = $this->filteredQuery();

        $events = NovaAuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event');
        $eventLabels = [
            'auth.login.succeeded' => 'Đăng nhập NOVA thành công', 'auth.login.failed' => 'Đăng nhập NOVA thất bại', 'auth.login.locked' => 'Tạm khóa đăng nhập do thử sai nhiều lần', 'auth.login.account_locked' => 'Tài khoản bị tạm khóa do nhập sai mật khẩu', 'access.rate_limited' => 'Chặn do thao tác quá nhanh', 'access.expired' => 'Quyền xem thông tin hết hạn', 'session.revoked_all_by_admin' => 'Admin thu hồi mọi phiên đăng nhập của một người', 'access.deny_rule_created' => 'Admin đặt quy tắc chặn truy cập', 'access.deny_rule_disabled' => 'Admin gỡ quy tắc chặn truy cập', 'crm.customer_phone_viewed' => 'Hiện số điện thoại khách hàng', 'crm.customer_phone_rate_limited' => 'Xem số điện thoại khách quá nhanh (bị chặn)', 'audit.exported' => 'Admin xuất nhật ký kiểm toán ra CSV', 'auth.password_changed' => 'Đổi mật khẩu', 'session.revoked_own' => 'Tự đăng xuất một thiết bị', 'session.revoked_others' => 'Đăng xuất các thiết bị khác', 'session.revoked_by_admin' => 'Admin thu hồi phiên đăng nhập', 'security.alert_acknowledged' => 'Admin đánh dấu đã xử lý cảnh báo bảo mật',
            'staff.bootstrap_admin' => 'Khởi tạo tài khoản Admin',
            'staff.created' => 'Tạo hồ sơ nhân sự',
            'staff.password_reset.cli' => 'Đặt lại mật khẩu nhân sự', 'staff.password_change_required' => 'Admin buộc nhân sự đổi mật khẩu', 'access.document_viewed' => 'Xem giấy tờ gốc', 'access.document_denied' => 'Bị chặn xem giấy tờ gốc', 'staff.password_reset.admin' => 'Admin đặt lại mật khẩu tạm cho nhân sự', 'staff.password_reset_request.dismissed' => 'Admin bỏ qua yêu cầu đặt lại mật khẩu', 'auth.password_reset_requested' => 'Nhân sự gửi yêu cầu đặt lại mật khẩu',
            'staff.status_changed' => 'Thay đổi trạng thái nhân sự',
            'staff.manager_transferred' => 'Chuyển quản lý nhân sự',
            'staff.handover_customer' => 'Bàn giao khách hàng',
            'staff.handover_listing' => 'Bàn giao nguồn hàng',
            'staff.handover_task' => 'Bàn giao công việc',
            'staff.handover_and_status_changed' => 'Tổng kết bàn giao và trạng thái nhân sự',
            'listing.intake_started' => 'Tiếp nhận nguồn hàng',
            'listing.information_requested' => 'Yêu cầu bổ sung thông tin nguồn hàng',
            'listing.information_resubmitted' => 'Gửi lại thông tin nguồn hàng',
            'listing.duplicate_check_started' => 'Bắt đầu kiểm tra trùng nguồn hàng',
            'listing.marked_duplicate' => 'Đánh dấu nguồn hàng trùng',
            'listing.verification_requested' => 'Chuyển nguồn hàng sang chờ xác minh',
            'listing.verified' => 'Xác minh nguồn hàng',
            'listing.rejected' => 'Từ chối nguồn hàng',
            'listing.approved' => 'Duyệt sản phẩm vào kho',
            'listing.inventory_viewed' => 'Xem chi tiết sản phẩm trong kho',
            'access.requested' => 'Xin quyền xem thông tin chủ nhà',
            'access.approved' => 'Duyệt quyền xem thông tin chủ nhà',
            'access.rejected' => 'Từ chối quyền xem thông tin chủ nhà',
            'access.cancelled' => 'Hủy yêu cầu xem thông tin chủ nhà',
            'access.revoked' => 'Thu hồi quyền xem thông tin chủ nhà',
            'access.contact_viewed' => 'Xem thông tin liên hệ chủ nhà',
            'access.contact_denied' => 'Bị chặn xem thông tin liên hệ chủ nhà',
            'listing.change_requested' => 'Đề xuất chỉnh sửa sản phẩm',
            'listing.change_approved' => 'Duyệt chỉnh sửa sản phẩm',
            'listing.change_rejected' => 'Từ chối chỉnh sửa sản phẩm',
            'valuation.comparison_estimate_created' => 'Lập bảng so sánh giá',
            'valuation.proposed' => 'Đề xuất giá sản phẩm',
            'valuation.proposal_approved' => 'Duyệt đề xuất giá',
            'valuation.approved_final' => 'Phê duyệt giá cuối cùng',
            'valuation.proposal_rejected' => 'Từ chối đề xuất giá',
            'price_reference.recorded' => 'Ghi nhận dữ liệu giá tham khảo',
            'price_reference.verified' => 'Xác minh dữ liệu giá tham khảo',
            'crm.need_saved' => 'Lưu nhu cầu khách hàng',
            'crm.lifecycle_changed' => 'Cập nhật tiến trình chăm sóc khách',
            'crm.matches_generated' => 'Tạo danh sách ghép sản phẩm',
            'crm.reverse_matches_generated' => 'Tạo ghép khách từ sản phẩm',
            'crm.match_confirmed' => 'Xác nhận sản phẩm phù hợp',
            'crm.match_dismissed' => 'Loại đề xuất ghép sản phẩm',
            'crm.match_introduced' => 'Ghi nhận đã giới thiệu sản phẩm',
            'crm.appointment_scheduled' => 'Tạo lịch hẹn khách hàng',
            'crm.appointment_status_changed' => 'Cập nhật kết quả lịch hẹn',
            'crm.customer_matches_viewed' => 'Xem danh sách ghép nhu cầu',
            'crm.customer_care_history_viewed' => 'Xem lịch sử chăm sóc khách',
            'crm.customer_profile_viewed' => 'Xem hồ sơ CRM khách hàng',
            'task.created' => 'Tạo công việc',
            'task.updated' => 'Cập nhật công việc',
            'task.status_changed' => 'Cập nhật trạng thái công việc',
            'marketing.draft_created' => 'Tạo nội dung marketing nháp',
            'marketing.draft_updated' => 'Cập nhật nội dung marketing nháp',
            'marketing.draft_marked_published' => 'Ghi nhận đã đăng nội dung marketing',
        ];
        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
        $total = NovaAuditLog::query()->count();

        return view('livewire.nova.audit-desk', compact('logs', 'events', 'eventLabels', 'total'))
            ->layout('components.layouts.nova', ['title' => 'Nhật ký kiểm toán']);
    }
}
