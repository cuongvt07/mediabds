<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\CustomerWork;
use App\Models\NovaAuditLog;
use App\Models\NovaCustomerListingMatch;
use App\Models\NovaCustomerNeed;
use App\Models\NovaCustomerAppointment;
use App\Services\NovaCrmService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerDesk extends Component
{
    use WithPagination;
    public string $activeTab = 'needs';
    /** needs list filter: all | open (still to work on) | done (matched, closed or paused) */
    public string $needFilter = 'all';
    public string $needSearch = '';
    public string $profileSection = 'overview';
    public bool $showForm = false;
    public bool $showAppointmentForm = false;
    public ?int $selectedNeedId = null;
    public ?int $profileNeedId = null;
    /** @var list<int> Customers whose phone the user chose to show in this page session (each choice is audited). */
    public array $revealedPhones = [];
    public ?int $appointmentNeedId = null;
    public string $appointmentAt = '';
    public string $appointmentType = 'call';
    public string $appointmentLocation = '';
    public string $appointmentNotes = '';
    public ?int $reviewAppointmentId = null;
    public string $appointmentFeedback = '';
    public ?int $activityCustomerId = null;
    public string $activityContent = '';
    public string $successMessage = '';
    public array $form = [
        'name' => '', 'phone' => '', 'transaction_type' => 'sale', 'source' => '', 'property_type' => '',
        'province_name' => '', 'district_name' => '', 'ward_name' => '',
        'budget_from' => '', 'budget_to' => '', 'area_from' => '', 'area_to' => '', 'criteria_notes' => '',
    ];

    public function mount(): void { $this->authorizeDesk(); }

    public function render()
    {
        $this->authorizeDesk();
        $doneStatuses = ['matched', 'transacted', 'paused'];
        $needCounts = ['all' => $this->scopedNeeds()->count(), 'done' => $this->scopedNeeds()->whereIn('lifecycle_status', $doneStatuses)->count()];
        $needCounts['open'] = $needCounts['all'] - $needCounts['done'];
        $needsQuery = $this->scopedNeeds()->with('customer.assignedUser');
        if ($this->needFilter === 'open') $needsQuery->whereNotIn('lifecycle_status', $doneStatuses);
        if ($this->needFilter === 'done') $needsQuery->whereIn('lifecycle_status', $doneStatuses);
        $search = trim($this->needSearch);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $needsQuery->whereHas('customer', fn ($c) => $c->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('phone', 'like', $like)));
        }
        $needs = $needsQuery->latest()->paginate(12);
        $matches = collect();
        if ($this->selectedNeedId) {
            $need = $this->findVisibleNeed($this->selectedNeedId);
            $matches = $need->matches()->with('listing')->orderByDesc('score')->get();
        }
        $appointments = $this->selectedNeedId ? $this->findVisibleNeed($this->selectedNeedId)->appointments()->with('creator')->get() : collect();
        $profileNeed = $this->profileNeedId ? $this->findVisibleNeed($this->profileNeedId)->load('customer.assignedUser') : null;
        $introducedMatches = $profileNeed ? $profileNeed->matches()->with('listing:id,code,title,property_type')->where('status', 'introduced')->latest('updated_at')->limit(10)->get() : collect();
        $profileMatches = $profileNeed ? $profileNeed->matches()->with('listing.novaValuations')->whereIn('status', ['suggested', 'confirmed', 'introduced'])->whereHas('listing', fn ($query) => $query->novaInventory()->where('is_sold', false))->orderByDesc('score')->limit(5)->get() : collect();
        $profileAppointments = $profileNeed ? $profileNeed->appointments()->with('creator')->limit(5)->get() : collect();
        $profileActivities = $profileNeed ? $profileNeed->customer->works()->with('user')->latest('work_date')->limit(5)->get() : collect();
        $activities = collect();
        if ($this->activityCustomerId) {
            $customer = Customer::query()->findOrFail($this->activityCustomerId);
            abort_unless(app(NovaCrmService::class)->customerVisible(auth()->user(), $customer), 403);
            $activities = $customer->works()->with('user')->limit(20)->get();
        }
        return view('livewire.nova.customer-desk', compact('needs', 'needCounts', 'introducedMatches', 'matches', 'activities', 'appointments', 'profileNeed', 'profileMatches', 'profileAppointments', 'profileActivities'))->layout('components.layouts.nova', ['title' => 'Khách hàng & ghép nhu cầu']);
    }

    public function setNeedFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'open', 'done'], true), 422);
        $this->needFilter = $filter;
        $this->resetPage();
    }

    public function updatedNeedSearch(): void { $this->resetPage(); }

    public function selectTab(string $tab): void
    {
        abort_unless(in_array($tab, ['needs', 'matches', 'care', 'profile'], true), 422);
        $this->activeTab = $tab;
        $this->successMessage = '';
    }

    /** Customer phones are masked by default; showing one is a deliberate, rate-limited, audited step. */
    public function revealPhone(int $customerId): void
    {
        $this->authorizeDesk();
        $customer = \App\Models\Customer::query()->findOrFail($customerId);
        abort_unless(app(NovaCrmService::class)->customerVisible(auth()->user(), $customer), 403);
        if (in_array($customerId, $this->revealedPhones, true)) return;
        $key = 'nova-customer-phone:' . auth()->id();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 30)) {
            $this->auditCustomerRead('crm.customer_phone_rate_limited', \App\Models\Customer::class, $customer->id, ['customer_id' => $customer->id]);
            abort(429, 'Bạn đang xem số điện thoại quá nhanh. Vui lòng chờ một phút.');
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key, 60);
        $this->auditCustomerRead('crm.customer_phone_viewed', \App\Models\Customer::class, $customer->id, ['customer_code' => $customer->code]);
        $this->revealedPhones[] = $customerId;
    }

    public function openProfile(int $needId): void
    {
        $need = $this->findVisibleNeed($needId);
        $this->auditCustomerRead('crm.customer_profile_viewed', NovaCustomerNeed::class, $need->id, ['customer_id' => $need->customer_id]);
        $this->profileNeedId = $need->id;
        $this->selectedNeedId = $need->id;
        $this->activityCustomerId = $need->customer_id;
        $this->profileSection = 'overview';
        $this->activeTab = 'profile';
    }

    public const CARE_PLAN_MARKER = 'Kế hoạch chăm sóc 7 ngày';

    private const CARE_PLAN_STEPS = [
        1 => 'Liên hệ lần đầu, xác nhận lại nhu cầu và ngân sách',
        2 => 'Gửi 2–3 sản phẩm phù hợp nhất (chỉ mã sản phẩm, không gửi địa chỉ/chủ nhà)',
        3 => 'Hỏi phản hồi về các sản phẩm đã gửi, ghi nhận tiêu chí điều chỉnh',
        4 => 'Đề xuất lịch xem sản phẩm',
        5 => 'Nhắc lịch xem / gửi thêm thông tin pháp lý, hạ tầng khu vực',
        6 => 'Hỏi cảm nhận sau xem, cập nhật mức độ quan tâm',
        7 => 'Chốt bước tiếp theo: tiếp tục chăm sóc, đàm phán hay tạm dừng',
    ];

    public function createCarePlan(int $needId): void
    {
        $this->authorizeDesk();
        $need = $this->findVisibleNeed($needId);
        $exists = \App\Models\NovaTask::query()->where('customer_need_id', $need->id)->where('description', 'like', self::CARE_PLAN_MARKER . '%')->whereIn('status', ['open', 'in_progress'])->exists();
        if ($exists) {
            $this->successMessage = 'Nhu cầu này đã có kế hoạch chăm sóc 7 ngày đang chạy.';
            return;
        }
        $assignee = (int) ($need->customer->assigned_user_id ?: auth()->id());
        $first = now()->addDay()->setTime(9, 0);
        \Illuminate\Support\Facades\DB::transaction(function () use ($need, $assignee, $first) {
            foreach (self::CARE_PLAN_STEPS as $day => $step) {
                $due = $first->copy()->addDays($day - 1);
                $task = \App\Models\NovaTask::query()->create([
                    'title' => 'Ngày ' . $day . ' · ' . $step, 'description' => self::CARE_PLAN_MARKER . ' — ngày ' . $day . '/7 · khách ' . $need->customer->code,
                    'customer_id' => $need->customer_id, 'customer_need_id' => $need->id,
                    'assignee_user_id' => $assignee, 'created_by_user_id' => auth()->id(),
                    'due_at' => $due, 'remind_at' => $due->copy()->subMinutes(30),
                ]);
                NovaAuditLog::query()->create(['actor_user_id' => auth()->id(), 'event' => 'task.created', 'subject_type' => \App\Models\NovaTask::class, 'subject_id' => $task->id, 'new_values' => ['title' => $task->title, 'customer_id' => $task->customer_id, 'assignee_user_id' => $assignee, 'due_at' => $due->toIso8601String(), 'source' => 'care_plan_7d']]);
            }
        });
        $this->successMessage = 'Đã tạo 7 việc chăm sóc cho 7 ngày tới trong mục Công việc.';
    }

    public function selectProfileSection(string $section): void
    {
        abort_unless(in_array($section, ['overview', 'need', 'matches', 'care'], true), 422);
        $need = $this->findVisibleNeed($this->profileNeedId ?? 0);
        $this->profileNeedId = $need->id;
        $this->profileSection = $section;
    }

    public function closeProfile(): void
    {
        $this->profileNeedId = null;
        $this->profileSection = 'overview';
        $this->activityCustomerId = null;
        $this->activeTab = 'needs';
    }

    public function openForm(): void { $this->activeTab = 'needs'; $this->resetValidation(); $this->form = array_fill_keys(array_keys($this->form), ''); $this->form['transaction_type'] = 'sale'; $this->showForm = true; }

    public function showMatches(int $needId): void
    {
        $need = $this->findVisibleNeed($needId);
        $this->auditCustomerRead('crm.customer_matches_viewed', NovaCustomerNeed::class, $need->id, ['customer_id' => $need->customer_id]);
        $this->selectedNeedId = $needId;
        $this->activeTab = $this->profileNeedId === $needId ? 'profile' : 'matches';
        if ($this->activeTab === 'profile') $this->profileSection = 'matches';
    }

    public function saveNeed(NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $this->validate([
            'form.name' => ['required','string','max:150'], 'form.phone' => ['required','string','min:9','max:32'],
            'form.transaction_type' => ['required','in:sale,rent'], 'form.source' => ['nullable','string','max:120'], 'form.property_type' => ['nullable','string','max:80'],
            'form.province_name' => ['nullable','string','max:100'], 'form.district_name' => ['nullable','string','max:100'], 'form.ward_name' => ['nullable','string','max:100'],
            'form.budget_from' => ['nullable','numeric','min:0'], 'form.budget_to' => ['nullable','numeric','min:0'],
            'form.area_from' => ['nullable','numeric','min:0'], 'form.area_to' => ['nullable','numeric','min:0'], 'form.criteria_notes' => ['nullable','string','max:4000'],
        ]);
        if ($this->form['budget_from'] && $this->form['budget_to'] && (float)$this->form['budget_from'] > (float)$this->form['budget_to']) $this->addError('form.budget_to', 'Ngân sách đến phải lớn hơn hoặc bằng ngân sách từ.');
        if ($this->form['area_from'] && $this->form['area_to'] && (float)$this->form['area_from'] > (float)$this->form['area_to']) $this->addError('form.area_to', 'Diện tích đến phải lớn hơn hoặc bằng diện tích từ.');
        if ($this->getErrorBag()->isNotEmpty()) return;
        try {
            $need = $service->saveNeed(auth()->user(), $this->form);
            $this->showForm = false; $this->selectedNeedId = $need->id;
            $this->successMessage = 'Đã lưu nhu cầu khách. Chọn “Tìm sản phẩm phù hợp” để tạo đề xuất ghép.';
            $this->resetPage();
        } catch (ValidationException $exception) { foreach ($exception->errors() as $field => $messages) $this->addError('form.' . $field, $messages[0]); }
    }

    public function generateMatches(int $needId, NovaCrmService $service): void
    {
        $need = $this->findVisibleNeed($needId);
        $count = $service->generateMatches(auth()->user(), $need);
        $this->selectedNeedId = $needId;
        $this->activeTab = $this->profileNeedId === $needId ? 'profile' : 'matches';
        if ($this->activeTab === 'profile') $this->profileSection = 'matches';
        $this->successMessage = $count ? "Đã cập nhật {$count} đề xuất từ sản phẩm đã vào kho. Nhân viên cần xác nhận trước khi giới thiệu." : 'Chưa có sản phẩm trong kho đạt ngưỡng phù hợp với nhu cầu này.';
    }

    public function updateLifecycle(int $needId, string $status, NovaCrmService $service): void
    {
        $service->updateLifecycle(auth()->user(), $this->findVisibleNeed($needId), $status);
        $this->successMessage = 'Đã cập nhật trạng thái chăm sóc khách hàng.';
    }

    public function beginAppointment(int $needId): void
    {
        $this->authorizeDesk();
        $this->findVisibleNeed($needId);
        $this->selectedNeedId = $needId;
        $this->activeTab = $this->profileNeedId === $needId ? 'profile' : 'care';
        if ($this->activeTab === 'profile') $this->profileSection = 'care';
        $this->appointmentNeedId = $needId;
        $this->appointmentAt = now()->addDay()->setTime(9, 0)->format('Y-m-d\\TH:i');
        $this->appointmentType = 'call';
        $this->appointmentLocation = '';
        $this->appointmentNotes = '';
        $this->showAppointmentForm = true;
    }

    public function saveAppointment(NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $this->validate([
            'appointmentNeedId' => ['required','integer'], 'appointmentAt' => ['required','date','after:now'],
            'appointmentType' => ['required','in:call,meeting,viewing'],
            'appointmentLocation' => ['nullable','string','max:255'], 'appointmentNotes' => ['nullable','string','max:2000'],
        ]);
        $need = $this->findVisibleNeed($this->appointmentNeedId);
        $service->createAppointment(auth()->user(), $need, [
            'scheduled_at' => $this->appointmentAt, 'appointment_type' => $this->appointmentType,
            'location' => $this->appointmentLocation, 'notes' => $this->appointmentNotes,
        ]);
        $this->showAppointmentForm = false;
        $this->selectedNeedId = $need->id;
        $this->successMessage = 'Đã tạo lịch hẹn và ghi audit trail.';
        $this->resetValidation();
    }

    public function reviewMatch(int $matchId, string $decision, NovaCrmService $service): void
    {
        $match = NovaCustomerListingMatch::query()->with('customer')->findOrFail($matchId);
        abort_unless($service->customerVisible(auth()->user(), $match->customer), 403);
        $service->reviewMatch(auth()->user(), $match, $decision);
        $this->successMessage = $decision === 'confirmed' ? 'Đã xác nhận đề xuất. Có thể tiếp tục tư vấn khách.' : 'Đã loại đề xuất khỏi danh sách phù hợp.';
    }

    public function markMatchIntroduced(int $matchId, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $match = NovaCustomerListingMatch::query()->findOrFail($matchId);
        abort_unless($this->findVisibleNeed($match->customer_need_id)->exists, 404);
        $service->markMatchIntroduced(auth()->user(), $match);
        $this->successMessage = 'Đã ghi nhận nhân viên giới thiệu sản phẩm này với khách. NOVA không tự gửi tin nhắn.';
    }

    public function showActivities(int $customerId): void
    {
        $this->authorizeDesk();
        $customer = Customer::query()->findOrFail($customerId);
        abort_unless(app(NovaCrmService::class)->customerVisible(auth()->user(), $customer), 403);
        $this->auditCustomerRead('crm.customer_care_history_viewed', Customer::class, $customer->id, ['view' => 'care_history']);
        $this->activityCustomerId = $customerId;
        $this->selectedNeedId = null;
        $this->showAppointmentForm = false;
        $this->activeTab = 'care';
        $this->activityContent = '';
    }

    public function logActivity(NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $this->validate(['activityCustomerId' => ['required','integer'], 'activityContent' => ['required','string','min:3','max:2000']]);
        $customer = Customer::query()->findOrFail($this->activityCustomerId);
        abort_unless($service->customerVisible(auth()->user(), $customer), 403);
        CustomerWork::query()->create(['customer_id' => $customer->id, 'user_id' => auth()->id(), 'work_date' => today(), 'content' => trim($this->activityContent), 'progress' => 'Đang chăm sóc']);
        $this->activityContent = '';
        $this->successMessage = 'Đã thêm ghi nhận vào lịch sử chăm sóc khách hàng.';
    }

    public function reviewAppointment(int $appointmentId, string $status, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $appointment = NovaCustomerAppointment::query()->findOrFail($appointmentId);
        abort_unless($service->customerVisible(auth()->user(), $appointment->customer), 403);
        if (! in_array($status, ['completed', 'cancelled'], true)) abort(422);
        if ($status === 'completed') {
            $this->reviewAppointmentId = $appointmentId;
            $this->appointmentFeedback = '';
            $this->addError('appointmentFeedback', 'Ghi phản hồi/kết quả cuộc hẹn rồi bấm Lưu kết quả.');
            return;
        }
        $this->reviewAppointmentId = null;
        $service->updateAppointmentStatus(auth()->user(), $appointment, 'cancelled');
        $this->successMessage = 'Đã hủy lịch hẹn.';
    }

    public function saveAppointmentFeedback(NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $this->validate(['reviewAppointmentId' => ['required','integer'], 'appointmentFeedback' => ['required','string','min:3','max:2000']]);
        $appointment = NovaCustomerAppointment::query()->findOrFail($this->reviewAppointmentId);
        abort_unless($service->customerVisible(auth()->user(), $appointment->customer), 403);
        $service->updateAppointmentStatus(auth()->user(), $appointment, 'completed', $this->appointmentFeedback);
        $this->reviewAppointmentId = null;
        $this->appointmentFeedback = '';
        $this->successMessage = 'Đã lưu kết quả lịch hẹn vào lịch sử chăm sóc.';
    }

    private function scopedNeeds()
    {
        $actor = auth()->user(); $query = NovaCustomerNeed::query()->whereHas('customer', function ($customers) use ($actor) {
            if ($actor->hasNovaRole(['admin'])) return;
            $ids = [(int)$actor->id];
            if ($actor->hasNovaRole(['team_lead_ctv','team_lead_expert'])) {
                $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
                $ids = array_merge($ids, \App\Models\NovaStaffRelationship::query()->where('manager_user_id',$actor->id)->where('branch',$branch)->where('status','active')->whereNull('effective_until')->pluck('staff_user_id')->map(fn($id)=>(int)$id)->all());
            }
            $customers->whereIn('assigned_user_id', $ids);
        });
        return $query;
    }
    private function auditCustomerRead(string $event, string $subjectType, int $subjectId, array $details): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => auth()->id(), 'event' => $event, 'subject_type' => $subjectType,
            'subject_id' => $subjectId, 'reason' => 'authorized_crm_detail_view', 'new_values' => $details,
            'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(),
        ]);
    }
    private function findVisibleNeed(int $id): NovaCustomerNeed { return $this->scopedNeeds()->with('customer')->findOrFail($id); }
    private function authorizeDesk(): void { abort_unless(auth()->user()?->hasNovaRole(['admin','team_lead_ctv','ctv','team_lead_expert','expert','consultant']) && auth()->user()->hasVerifiedNovaSession(), 403); }
}
