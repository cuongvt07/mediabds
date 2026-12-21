<?php

namespace App\Livewire\Nova;

use App\Models\NovaIntakeDraft;
use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffProfile;
use App\Models\NovaStaffRelationship;
use App\Models\RealEstateListing;
use App\Models\User;
use App\Services\NovaListingWorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ListingIntake extends Component
{
    use WithFileUploads, WithPagination;

    public bool $showForm = false;
    public string $search = '';
    public array $media = [];
    public array $duplicateCandidates = [];
    public array $duplicateOptions = [];
    public bool $duplicatesConfirmed = false;
    public bool $duplicatesChecked = false;
    public string $decisionReason = '';
    public ?int $duplicateOf = null;
    public ?int $activeWorkflowId = null;
    public ?int $editingWorkflowId = null;
    /** '' = every status; otherwise one of the workflow statuses */
    public string $statusFilter = '';
    /** True when a manager edits someone else's intake: owner name/phone stay hidden and are kept unless retyped. */
    public bool $contactLocked = false;
    public string $actionError = '';
    public string $successMessage = '';
    public int $step = 1;
    public int $maxStep = 1;
    public string $draftMessage = '';

    public array $form = [
        'title' => '', 'transaction_type' => 'Cần bán', 'property_type' => 'Nhà phố',
        'province_name' => '', 'district_name' => '', 'ward_name' => '', 'precise_address' => '',
        'land_type' => '', 'land_area' => '', 'front_width' => '', 'road_width' => '',
        'construction_area' => '', 'usable_area' => '', 'floors' => '', 'bedrooms' => '',
        'toilets' => '', 'asking_price' => '', 'price_unit' => 'Tỷ', 'legal_status' => '',
        'legal_notes' => '', 'owner_name' => '', 'owner_phone' => '', 'description' => '',
        'video_link' => '', 'source_user_id' => null, 'owner_user_id' => null,
        'project_name' => '', 'tower' => '', 'unit_code' => '', 'unit_type' => 'Căn thường',
        'net_area' => '', 'gross_area' => '', 'floor_level' => '', 'balcony_direction' => '', 'view_type' => '',
        'negotiable_price' => '', 'red_book' => '', 'sale_contract' => '', 'ownership_term' => '', 'mortgage_status' => '',
        'accuracy_confirmed' => false,
    ];

    public const APARTMENT_OPTIONS = [
        'unit_type' => ['Căn thường', 'Studio', 'Duplex', 'Penthouse', 'Officetel'],
        'balcony_direction' => ['Đông', 'Tây', 'Nam', 'Bắc', 'Đông Nam', 'Đông Bắc', 'Tây Nam', 'Tây Bắc'],
        'view_type' => ['View biển', 'View sông', 'View thành phố', 'View nội khu', 'View công viên', 'Khác'],
        'red_book' => ['Đã có', 'Đang làm', 'Chưa có'],
        'sale_contract' => ['Có', 'Chưa có'],
        'ownership_term' => ['Lâu dài', '50 năm', 'Khác'],
        'mortgage_status' => ['Không', 'Đang thế chấp'],
    ];

    public function mount(): void
    {
        $this->authorizeIntake();
        $this->form['source_user_id'] = auth()->id();
        $this->form['owner_user_id'] = auth()->id();
    }

    /** The signed-in person's own draft, or null. Drafts older than the retention period are deleted on sight. */
    private function currentDraft(): ?NovaIntakeDraft
    {
        $draft = NovaIntakeDraft::query()->where('user_id', auth()->id())->first();
        if ($draft && $draft->updated_at->lt(now()->subDays(NovaIntakeDraft::TTL_DAYS))) {
            $draft->delete();
            return null;
        }
        if ($draft) {
            try {
                $draft->payload; // decrypt now: a draft that cannot be read (rotated key, damaged row) is dropped, never a 500
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                $draft->delete();
                return null;
            }
        }
        return $draft;
    }

    /** Only known text fields are kept; identity, the accuracy confirmation and uploaded files are never part of a draft. */
    private function draftableForm(array $source): array
    {
        $blocked = ['source_user_id', 'owner_user_id', 'accuracy_confirmed', 'supplement_note'];
        $clean = [];
        foreach ($this->form as $key => $default) {
            if (in_array($key, $blocked, true) || ! array_key_exists($key, $source)) continue;
            $value = $source[$key];
            if (is_string($value) || is_int($value) || is_float($value)) $clean[$key] = mb_substr((string) $value, 0, 10000);
        }
        return $clean;
    }

    public function saveDraft(): void
    {
        $this->authorizeIntake();
        abort_if($this->editingWorkflowId, 409);
        $this->draftMessage = '';
        $data = $this->draftableForm($this->form);
        $filled = collect($data)->except(['transaction_type', 'property_type', 'price_unit', 'unit_type'])->filter(fn ($v) => trim((string) $v) !== '');
        if ($filled->isEmpty()) {
            $this->draftMessage = 'Chưa có thông tin nào để lưu nháp.';
            return;
        }
        NovaIntakeDraft::query()->updateOrCreate(['user_id' => auth()->id()], ['payload' => $data, 'step' => max(1, min(4, $this->step))]);
        $this->draftMessage = 'Đã lưu nháp lúc ' . now()->format('H:i') . '. Ảnh và tài liệu đính kèm chưa được lưu trong nháp, hãy chọn lại khi gửi.';
    }

    public function resumeDraft(): void
    {
        $this->authorizeIntake();
        $draft = $this->currentDraft();
        abort_unless($draft, 404);
        $this->resetValidation();
        $this->reset(['duplicateCandidates', 'duplicatesConfirmed', 'duplicatesChecked', 'media', 'actionError', 'editingWorkflowId', 'contactLocked']);
        $this->resetForm();
        $this->form = array_merge($this->form, $this->draftableForm((array) $draft->payload));
        $this->step = max(1, min(4, (int) $draft->step));
        $this->maxStep = $this->step; // validation still runs when moving forward
        $this->draftMessage = '';
        $this->showForm = true;
    }

    public function discardDraft(): void
    {
        $this->authorizeIntake();
        NovaIntakeDraft::query()->where('user_id', auth()->id())->delete();
        $this->draftMessage = '';
        $this->successMessage = 'Đã xóa bản nháp.';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        abort_unless($status === '' || in_array($status, NovaListingWorkflow::STATUSES, true), 422);
        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeIntake();

        $query = $this->scopedWorkflows();
        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->whereHas('listing', fn ($listing) => $listing
                ->where('title', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%"));
        }

        $baseQuery = clone $query;
        $statusCounts = (clone $baseQuery)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        if ($this->statusFilter !== '') $query->where('status', $this->statusFilter);
        $workflows = $query->with(['listing', 'sourceUser', 'enteredBy', 'owner', 'duplicateOf', 'valuations'])->latest('submitted_at')->paginate(12);
        $editableWorkflowIds = $workflows->getCollection()->filter(fn (NovaListingWorkflow $workflow) => $this->canEditWorkflow($workflow))->pluck('id')->all();
        $allowedUsers = User::query()->whereIn('id', $this->allowedUserIds())->orderBy('name')->get(['id', 'name']);

        return view('livewire.nova.listing-intake', [
            'draft' => $this->currentDraft(),
            'workflows' => $workflows,
            'editableWorkflowIds' => $editableWorkflowIds,
            'allowedUsers' => $allowedUsers,
            'statusCounts' => $statusCounts,
            'totalInScope' => $baseQuery->count(),
            'initialReviewCount' => (clone $baseQuery)->whereIn('status', ['new_submitted', 'duplicate_check'])->count(),
            'verificationCount' => (clone $baseQuery)->whereIn('status', ['pending_verification', 'pending_approval'])->count(),
            'statusLabels' => [
                'new_submitted' => 'Mới gửi', 'duplicate_check' => 'Kiểm tra trùng',
                'pending_verification' => 'Chờ xác minh', 'needs_information' => 'Cần bổ sung',
                'pending_approval' => 'Chờ duyệt sản phẩm', 'approved' => 'Đã duyệt vào kho',
                'rejected' => 'Từ chối', 'duplicate' => 'Đã xác định trùng',
            ],
        ])->layout('components.layouts.nova', ['title' => 'Nguồn hàng']);
    }

    public function openForm(): void
    {
        $this->authorizeIntake();
        $this->resetValidation();
        $this->reset(['duplicateCandidates', 'duplicatesConfirmed', 'duplicatesChecked', 'media', 'actionError', 'editingWorkflowId', 'contactLocked', 'draftMessage']);
        $this->step = 1;
        $this->maxStep = 1;
        $this->showForm = true;
    }

    public function editRequestedInformation(int $workflowId): void
    {
        $this->authorizeIntake();
        $workflow = $this->scopedWorkflows()->with('listing.novaApartment')->findOrFail($workflowId);
        abort_unless($workflow->status === 'needs_information', 409);
        abort_unless($this->canEditWorkflow($workflow), 403);

        $listing = $workflow->listing;
        $this->contactLocked = ! app(\App\Services\NovaAccessService::class)->hasDirectContactAccess(auth()->user(), $workflow);
        $this->form = [
            'title' => $listing->title,
            'transaction_type' => $listing->type,
            'property_type' => $listing->property_type,
            'province_name' => $listing->province_name,
            'district_name' => $listing->district_name,
            'ward_name' => $listing->ward_name,
            'precise_address' => $workflow->precise_address,
            'land_type' => $workflow->land_type ?? '',
            'land_area' => $listing->area,
            'front_width' => $listing->front_width,
            'road_width' => $listing->road_width,
            'construction_area' => $workflow->construction_area,
            'usable_area' => $workflow->usable_area,
            'floors' => $listing->floors,
            'bedrooms' => $listing->bedrooms,
            'toilets' => $listing->toilets,
            'asking_price' => $listing->price,
            'price_unit' => $listing->price_unit,
            'legal_status' => $workflow->legal_status,
            'legal_notes' => $workflow->legal_notes ?? '',
            'owner_name' => $this->contactLocked ? '' : $workflow->owner_name,
            'owner_phone' => $this->contactLocked ? '' : $workflow->owner_phone,
            'description' => $listing->description ?? '',
            'video_link' => $listing->youtube_link ?? '',
            'source_user_id' => $workflow->source_user_id,
            'owner_user_id' => $workflow->owner_user_id,
            'supplement_note' => '',
            'accuracy_confirmed' => false,
        ] + $this->apartmentFormValues($listing->novaApartment);
        $this->editingWorkflowId = $workflow->id;
        $this->step = 1;
        $this->maxStep = 4; // existing data: every step can be reviewed freely
        $this->reset(['media', 'duplicateCandidates', 'duplicatesConfirmed', 'duplicatesChecked', 'actionError']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function updatedForm(): void
    {
        $this->duplicateCandidates = [];
        $this->duplicatesChecked = false;
        $this->duplicatesConfirmed = false;
    }

    public function beginDuplicateDecision(int $workflowId): void
    {
        $this->authorizeIntake();
        $workflow = $this->scopedWorkflows()->with('listing')->findOrFail($workflowId);
        $listing = $workflow->listing;
        $this->duplicateOptions = RealEstateListing::query()
            ->where('id', '<>', $listing->id)
            ->where(function ($query) use ($listing) {
                if ($listing->ward_name) {
                    $query->where('ward_name', $listing->ward_name)
                        ->orWhere('district_name', $listing->district_name);
                } elseif ($listing->district_name) {
                    $query->where('district_name', $listing->district_name);
                } else {
                    $query->where('province_name', $listing->province_name);
                }
            })
            ->orderByRaw('ABS(COALESCE(area, 0) - ?) ASC', [(float) $listing->area])
            ->limit(30)
            ->get(['id', 'code', 'title', 'area', 'ward_name', 'district_name'])
            ->map(fn (RealEstateListing $candidate) => [
                'id' => $candidate->id,
                'code' => $candidate->code ?: 'SP-' . $candidate->id,
                'title' => $candidate->title,
                'area' => $candidate->area,
                'location' => implode(', ', array_filter([$candidate->ward_name, $candidate->district_name])),
            ])->all();
        $this->resetValidation();
        $this->actionError = '';
        $this->activeWorkflowId = $workflowId;
        $this->duplicateOf = null;
        $this->decisionReason = '';
    }

    public function screenDuplicates(): void
    {
        $this->authorizeIntake();
        $apartment = ($this->form['property_type'] ?? '') === 'Căn hộ';
        $this->validate([
            'form.province_name' => ['required', 'string', 'max:100'],
            'form.district_name' => ['required', 'string', 'max:100'],
            'form.ward_name' => ['required', 'string', 'max:100'],
            $apartment ? 'form.net_area' : 'form.land_area' => ['required', 'numeric', 'min:1', 'max:1000000'],
        ]);

        $area = (float) $this->form[$apartment ? 'net_area' : 'land_area'];
        // Same project and unit code is a strong duplicate signal regardless of the area written down.
        $sameUnitIds = ($apartment && trim((string) $this->form['unit_code']) !== '' && trim((string) $this->form['project_name']) !== '')
            ? \App\Models\NovaApartmentDetail::query()->where('project_name', trim($this->form['project_name']))->where('unit_code', trim($this->form['unit_code']))
                ->when($this->editingWorkflowId, fn ($q) => $q->where('listing_id', '!=', NovaListingWorkflow::query()->whereKey($this->editingWorkflowId)->value('listing_id')))
                ->pluck('listing_id')->all()
            : [];
        $minimum = max(0, $area * 0.95);
        $maximum = $area * 1.05;

        $this->duplicateCandidates = RealEstateListing::query()
            ->with('novaWorkflow:id,listing_id,source_user_id,submitted_at')
            ->where('is_sold', false)
            ->where(function ($outer) use ($minimum, $maximum, $sameUnitIds) {
                $outer->where(function ($query) use ($minimum, $maximum) {
                    $query->where('area', '>=', $minimum)->where('area', '<=', $maximum)
                        ->where(function ($place) {
                            $place->where('ward_name', $this->form['ward_name'])->orWhere('district_name', $this->form['district_name']);
                        });
                })->when($sameUnitIds !== [], fn ($q) => $q->orWhereIn('id', $sameUnitIds));
            })
            ->orderByRaw('ABS(area - ?) ASC', [$area])
            ->limit(8)
            ->get(['id', 'code', 'title', 'property_type', 'area', 'ward_name', 'district_name', 'status'])
            ->map(fn (RealEstateListing $listing) => [
                'id' => $listing->id,
                'code' => $listing->code ?: 'SP-' . $listing->id,
                'title' => $listing->title,
                'property_type' => $listing->property_type,
                'area' => $listing->area,
                'ward_name' => $listing->ward_name,
                'district_name' => $listing->district_name,
            ])->all();

        $this->duplicatesChecked = true;
        $this->duplicatesConfirmed = false;
    }

    private const STEP_FIELDS = [
        1 => ['form.title', 'form.transaction_type', 'form.property_type', 'form.province_name', 'form.district_name', 'form.ward_name', 'form.precise_address', 'form.asking_price', 'form.price_unit', 'form.project_name', 'form.tower', 'form.unit_code'],
        2 => ['form.land_type', 'form.land_area', 'form.front_width', 'form.road_width', 'form.construction_area', 'form.usable_area', 'form.floors', 'form.bedrooms', 'form.toilets', 'form.description', 'form.unit_type', 'form.net_area', 'form.gross_area', 'form.floor_level', 'form.balcony_direction', 'form.view_type', 'form.negotiable_price'],
        3 => ['form.legal_status', 'form.legal_notes', 'form.video_link', 'media', 'media.*', 'form.red_book', 'form.sale_contract', 'form.ownership_term', 'form.mortgage_status'],
        4 => ['form.owner_name', 'form.owner_phone', 'form.source_user_id', 'form.owner_user_id', 'form.supplement_note', 'form.accuracy_confirmed'],
    ];

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'accepted' => 'Vui lòng tích ô xác nhận thông tin chính xác trước khi gửi nguồn.',
            'numeric' => ':attribute phải là một số.',
            'integer' => ':attribute phải là số nguyên.',
            'min.numeric' => ':attribute phải từ :min trở lên.',
            'max.numeric' => ':attribute không được lớn hơn :max.',
            'min.string' => ':attribute cần có ít nhất :min ký tự.',
            'max.string' => ':attribute không được vượt quá :max ký tự.',
            'in' => ':attribute không hợp lệ, vui lòng chọn lại.',
            'url' => ':attribute phải là một liên kết hợp lệ (bắt đầu bằng https://).',
            'lte' => ':attribute không được cao hơn giá chào.',
            'mimes' => ':attribute chỉ nhận định dạng: :values.',
            'max.file' => 'Mỗi tệp không được lớn hơn 20 MB.',
            'max.array' => 'Chỉ được tải lên tối đa :max tệp.',
            'exists' => ':attribute không hợp lệ.',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'form.title' => 'tên nguồn hàng', 'form.transaction_type' => 'nhu cầu giao dịch', 'form.property_type' => 'loại bất động sản',
            'form.province_name' => 'tỉnh / thành phố', 'form.district_name' => 'quận / huyện', 'form.ward_name' => 'phường / xã',
            'form.precise_address' => 'địa chỉ chính xác', 'form.asking_price' => 'giá chào', 'form.price_unit' => 'đơn vị giá',
            'form.land_area' => 'diện tích đất', 'form.front_width' => 'ngang mặt tiền', 'form.road_width' => 'đường trước nhà',
            'form.construction_area' => 'diện tích xây dựng', 'form.usable_area' => 'diện tích sử dụng', 'form.floors' => 'số tầng',
            'form.bedrooms' => 'số phòng ngủ', 'form.toilets' => 'số toilet', 'form.land_type' => 'loại đất',
            'form.legal_status' => 'tình trạng pháp lý', 'form.legal_notes' => 'ghi chú pháp lý', 'form.video_link' => 'liên kết video',
            'form.owner_name' => 'tên chủ nhà', 'form.owner_phone' => 'điện thoại chủ nhà', 'form.description' => 'mô tả',
            'form.supplement_note' => 'ghi chú bổ sung', 'form.source_user_id' => 'người lấy nguồn', 'form.owner_user_id' => 'người phụ trách',
            'form.project_name' => 'tên dự án', 'form.tower' => 'tòa / tháp', 'form.unit_code' => 'mã căn', 'form.unit_type' => 'loại căn',
            'form.net_area' => 'diện tích thông thủy', 'form.gross_area' => 'diện tích tim tường', 'form.floor_level' => 'tầng',
            'form.balcony_direction' => 'hướng ban công', 'form.view_type' => 'view', 'form.negotiable_price' => 'giá thương lượng',
            'form.red_book' => 'tình trạng sổ hồng', 'form.sale_contract' => 'hợp đồng mua bán', 'form.ownership_term' => 'thời hạn sở hữu',
            'form.mortgage_status' => 'tình trạng thế chấp', 'form.accuracy_confirmed' => 'cam kết thông tin chính xác',
            'media' => 'tệp đính kèm', 'media.*' => 'tệp đính kèm',
        ];
    }

    /** @return array<string, array<int, string>> */
    private function intakeRules(): array
    {
        $apartment = ($this->form['property_type'] ?? '') === 'Căn hộ';
        $rules = [
            'form.title' => ['required', 'string', 'min:8', 'max:255'],
            'form.transaction_type' => ['required', 'in:Cần bán,Cho thuê'],
            'form.property_type' => ['required', 'in:Đất nền,Nhà phố,Căn hộ,Biệt thự,Mặt bằng'],
            'form.province_name' => ['required', 'string', 'max:100'],
            'form.district_name' => ['required', 'string', 'max:100'],
            'form.ward_name' => ['required', 'string', 'max:100'],
            'form.precise_address' => ['required', 'string', 'max:255'],
            'form.land_area' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'form.front_width' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'form.road_width' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'form.construction_area' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'form.usable_area' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'form.floors' => ['nullable', 'integer', 'min:0', 'max:200'],
            'form.bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'form.toilets' => ['nullable', 'integer', 'min:0', 'max:100'],
            'form.asking_price' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'form.price_unit' => ['required', 'in:Tỷ,Triệu,VND'],
            'form.land_type' => ['nullable', 'string', 'max:80'],
            'form.legal_status' => ['required', 'in:Đã có sổ,Đang hoàn thiện,Chưa rõ,Khác'],
            'form.legal_notes' => ['nullable', 'string', 'max:2000'],
            'form.owner_name' => [$this->contactLocked ? 'nullable' : 'required', 'string', 'max:255'],
            'form.owner_phone' => [$this->contactLocked ? 'nullable' : 'required', 'string', 'max:32'],
            'form.description' => ['nullable', 'string', 'max:10000'],
            'form.video_link' => ['nullable', 'url', 'max:2048'],
            'form.supplement_note' => [$this->editingWorkflowId ? 'required' : 'nullable', 'string', 'min:5', 'max:1000'],
            'form.source_user_id' => ['required', 'integer', 'exists:users,id'],
            'form.owner_user_id' => ['required', 'integer', 'exists:users,id'],
            'media' => ['array', 'max:10'],
            'media.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,mp4', 'max:20480'],
            'form.accuracy_confirmed' => [$this->editingWorkflowId ? 'nullable' : 'accepted'],
        ];
        $options = fn (string $key) => 'in:' . implode(',', self::APARTMENT_OPTIONS[$key]);
        if ($apartment) {
            // The net (thông thủy) area is the canonical area of an apartment; land-only fields do not apply.
            $rules['form.land_area'] = ['nullable', 'numeric'];
            $rules += [
                'form.project_name' => ['required', 'string', 'max:150'],
                'form.tower' => ['nullable', 'string', 'max:60'],
                'form.unit_code' => ['required', 'string', 'max:40'],
                'form.unit_type' => ['nullable', $options('unit_type')],
                'form.net_area' => ['required', 'numeric', 'min:1', 'max:100000'],
                'form.gross_area' => ['nullable', 'numeric', 'min:0', 'max:100000'],
                'form.floor_level' => ['nullable', 'integer', 'min:0', 'max:200'],
                'form.balcony_direction' => ['nullable', $options('balcony_direction')],
                'form.view_type' => ['nullable', $options('view_type')],
                'form.negotiable_price' => ['nullable', 'numeric', 'min:0', 'lte:form.asking_price'],
                'form.red_book' => ['nullable', $options('red_book')],
                'form.sale_contract' => ['nullable', $options('sale_contract')],
                'form.ownership_term' => ['nullable', $options('ownership_term')],
                'form.mortgage_status' => ['nullable', $options('mortgage_status')],
            ];
        }

        return $rules;
    }

    /** Validate everything; on failure jump to the first wizard step that has an error. */
    private function validateIntake(): void
    {
        try {
            $this->validate($this->intakeRules());
        } catch (ValidationException $exception) {
            $keys = array_keys($exception->errors());
            foreach (self::STEP_FIELDS as $step => $fields) {
                foreach ($keys as $key) {
                    foreach ($fields as $field) {
                        if ($key === $field || (str_ends_with($field, '.*') && str_starts_with($key, substr($field, 0, -1)))) {
                            $this->step = $step;
                            $this->maxStep = max($this->maxStep, $step);
                            throw $exception;
                        }
                    }
                }
            }
            throw $exception;
        }
    }

    public function nextStep(): void
    {
        $this->authorizeIntake();
        abort_unless($this->step >= 1 && $this->step < 4, 409);
        $rules = array_intersect_key($this->intakeRules(), array_flip(self::STEP_FIELDS[$this->step]));
        $this->validate($rules);
        $this->step++;
        $this->maxStep = max($this->maxStep, $this->step);
    }

    public function previousStep(): void
    {
        $this->authorizeIntake();
        if ($this->step > 1) $this->step--;
    }

    /** Only steps that were already reached can be opened again; moving forward still goes through validation. */
    public function goToStep(int $step): void
    {
        $this->authorizeIntake();
        if ($step >= 1 && $step <= $this->maxStep) $this->step = $step;
    }

    public function submit(NovaListingWorkflowService $service): void
    {
        $this->authorizeIntake();
        $this->validateIntake();

        if (! $this->duplicatesChecked) {
            $this->screenDuplicates();
        }

        if ($this->duplicateCandidates !== [] && ! $this->duplicatesConfirmed) {
            $this->addError('duplicatesConfirmed', 'Hãy kiểm tra danh sách gần giống và xác nhận trước khi gửi nguồn.');
            return;
        }

        $mediaPaths = [];
        try {
            foreach ($this->media as $file) {
                $mediaPaths[] = $file->store('nova/intakes/' . now()->format('Y/m'), 'local');
            }

            $data = $this->form;
            if (($data['property_type'] ?? '') === 'Căn hộ') {
                $data['land_area'] = $data['net_area'];
                foreach (['land_type', 'front_width', 'road_width', 'construction_area', 'usable_area', 'floors'] as $landOnly) $data[$landOnly] = '';
            }
            $workflow = $this->editingWorkflowId
                ? $service->updateIntake(auth()->user(), $this->editingWorkflowId, $data, $mediaPaths)
                : $service->createIntake(auth()->user(), $data, $mediaPaths);
            if (! $this->editingWorkflowId) NovaIntakeDraft::query()->where('user_id', auth()->id())->delete();
            $this->showForm = false;
            $this->successMessage = ($this->editingWorkflowId ? 'Đã bổ sung hồ sơ ' : 'Đã gửi nguồn hàng ')
                . ($workflow->listing?->code ?? '') . '. Hồ sơ đang ở trạng thái Mới gửi.';
            $this->resetForm();
        } catch (\Throwable $exception) {
            foreach ($mediaPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            if ($exception instanceof ValidationException) {
                throw $exception;
            }
            if ($exception instanceof AuthorizationException) {
                abort(403, $exception->getMessage());
            }

            report($exception);
            $this->actionError = 'Chưa thể lưu nguồn hàng. Dữ liệu vẫn được giữ trên biểu mẫu để bạn thử lại.';
        }
    }

    public function startDuplicateCheck(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->runAction(fn () => $service->startDuplicateCheck(auth()->user(), $workflowId), 'Đã mở bước kiểm tra trùng.');
    }

    public function requestVerification(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->runAction(fn () => $service->requestVerification(auth()->user(), $workflowId), 'Đã chuyển hồ sơ sang chờ xác minh.');
    }

    public function requestInformation(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->validate(['decisionReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->runAction(fn () => $service->requestInformation(auth()->user(), $workflowId, trim($this->decisionReason)), 'Đã yêu cầu bổ sung thông tin.');
    }

    public function markDuplicate(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->validate([
            'duplicateOf' => ['required', 'integer', 'exists:real_estate_listings,id'],
            'decisionReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $this->runAction(fn () => $service->markDuplicate(auth()->user(), $workflowId, (int) $this->duplicateOf, trim($this->decisionReason)), 'Đã ghi nhận nguồn trùng.');
    }

    public function verify(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->validate(['decisionReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->runAction(fn () => $service->verify(auth()->user(), $workflowId, trim($this->decisionReason)), 'Đã xác minh. Hồ sơ chuyển sang chờ duyệt sản phẩm và định giá.');
    }

    public function approveProduct(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->validate(['decisionReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->runAction(fn () => $service->approve(auth()->user(), $workflowId, trim($this->decisionReason)), 'Đã duyệt sản phẩm vào kho NOVA. Hồ sơ vẫn giữ trạng thái riêng với trang web công khai.');
    }

    public function reject(int $workflowId, NovaListingWorkflowService $service): void
    {
        $this->validate(['decisionReason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->runAction(fn () => $service->reject(auth()->user(), $workflowId, trim($this->decisionReason)), 'Đã từ chối hồ sơ và lưu lý do.');
    }

    public function beginDecision(int $workflowId, ?int $duplicateOf = null): void
    {
        $this->authorizeIntake();
        $this->resetValidation();
        $this->actionError = '';
        $this->duplicateOptions = [];
        $this->activeWorkflowId = $workflowId;
        $this->duplicateOf = $duplicateOf;
        $this->decisionReason = '';
    }

    public function cancelDecision(): void
    {
        $this->resetValidation();
        $this->reset(['activeWorkflowId', 'duplicateOf', 'decisionReason', 'duplicateOptions']);
    }

    private function runAction(callable $action, string $message): void
    {
        $this->authorizeIntake();
        $this->actionError = '';
        try {
            $action();
            $this->successMessage = $message;
            $this->cancelDecision();
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    private function scopedWorkflows()
    {
        $user = auth()->user();
        $query = NovaListingWorkflow::query();
        if ($user->hasNovaRole(['admin'])) {
            return $query;
        }

        $ids = $this->allowedUserIds();
        return $query->where(function ($scope) use ($ids) {
            $scope->whereIn('source_user_id', $ids)
                ->orWhereIn('entered_by_user_id', $ids)
                ->orWhereIn('owner_user_id', $ids);
        });
    }

    private function canEditWorkflow(NovaListingWorkflow $workflow): bool
    {
        $actor = auth()->user();
        if ((int) $workflow->entered_by_user_id === (int) $actor->id || $actor->hasNovaRole(['admin'])) {
            return true;
        }

        return $actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])
            && NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('staff_user_id', $workflow->entered_by_user_id)
                ->where('branch', $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert')
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->exists();
    }

    private function allowedUserIds(): array
    {
        $actor = auth()->user();
        $profile = $actor->novaStaffProfile;
        $ids = [(int) $actor->id];

        if (in_array($profile?->nova_role, ['team_lead_ctv', 'team_lead_expert'], true)) {
            $ids = array_merge($ids, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', $profile->nova_role === 'team_lead_ctv' ? 'ctv' : 'expert')
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        } elseif ($profile?->nova_role === 'admin') {
            $ids = NovaStaffProfile::query()->whereIn('status', ['active', 'training'])->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        }

        return array_values(array_unique($ids));
    }

    private function authorizeIntake(): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']), 403);
        abort_unless(auth()->user()?->hasVerifiedNovaSession(), 403);
    }

    /** @return array<string, mixed> */
    private function apartmentFormValues(?\App\Models\NovaApartmentDetail $detail): array
    {
        $values = [];
        foreach (array_keys(\App\Models\NovaApartmentDetail::FORM_FIELDS) as $key) $values[$key] = $detail?->{$key} ?? ($key === 'unit_type' ? 'Căn thường' : '');
        return $values;
    }

    private function resetForm(): void
    {
        $this->reset(['media', 'duplicateCandidates', 'duplicatesConfirmed', 'duplicatesChecked', 'editingWorkflowId', 'contactLocked']);
        $this->step = 1;
        $this->maxStep = 1;
        $this->form = [
            'title' => '', 'transaction_type' => 'Cần bán', 'property_type' => 'Nhà phố',
            'province_name' => '', 'district_name' => '', 'ward_name' => '', 'precise_address' => '',
            'land_type' => '', 'land_area' => '', 'front_width' => '', 'road_width' => '',
            'construction_area' => '', 'usable_area' => '', 'floors' => '', 'bedrooms' => '',
            'toilets' => '', 'asking_price' => '', 'price_unit' => 'Tỷ', 'legal_status' => '',
            'legal_notes' => '', 'owner_name' => '', 'owner_phone' => '', 'description' => '',
            'video_link' => '', 'source_user_id' => auth()->id(), 'owner_user_id' => auth()->id(), 'supplement_note' => '',
            'project_name' => '', 'tower' => '', 'unit_code' => '', 'unit_type' => 'Căn thường',
        'net_area' => '', 'gross_area' => '', 'floor_level' => '', 'balcony_direction' => '', 'view_type' => '',
        'negotiable_price' => '', 'red_book' => '', 'sale_contract' => '', 'ownership_term' => '', 'mortgage_status' => '',
        'accuracy_confirmed' => false,
        ];
    }
}
