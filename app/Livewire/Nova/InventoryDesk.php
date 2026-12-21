<?php

namespace App\Livewire\Nova;

use App\Models\NovaListingWorkflow;
use App\Models\RealEstateListing;
use App\Models\NovaListingChangeRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaStaffRelationship;
use App\Services\NovaAccessService;
use App\Services\NovaListingChangeRequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class InventoryDesk extends Component
{
    use WithPagination;
    use WithFileUploads;

    public string $search = '';
    public string $propertyType = '';
    public string $transactionType = '';
    public string $province = '';
    public string $minPrice = '';
    public string $maxPrice = '';
    public string $availability = 'active';
    public ?int $selectedListingId = null;
    public string $detailTab = 'info';
    public bool $showChangeRequest = false;
    public array $changeForm = [];
    public array $changeMedia = [];
    public string $changeReason = '';
    public string $reviewNote = '';
    public string $changeMessage = '';
    public string $changeError = '';
    public bool $showAccessRequest = false;
    public string $accessPermission = 'contact.view';
    public array $accessForm = ['duration' => 240, 'purpose' => 'introduce_customer', 'reason' => ''];
    public ?array $contact = null;
    public string $accessMessage = '';
    public string $accessError = '';

    public function mount(): void
    {
        $this->authorizeInventory();
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedPropertyType(): void { $this->resetPage(); }
    public function updatedTransactionType(): void { $this->resetPage(); }
    public function updatedProvince(): void { $this->resetPage(); }
    public function updatedMinPrice(): void { $this->resetPage(); }
    public function updatedMaxPrice(): void { $this->resetPage(); }
    public function updatedAvailability(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->authorizeInventory();
        $this->reset(['search', 'propertyType', 'transactionType', 'province', 'minPrice', 'maxPrice']);
        $this->availability = 'active';
        $this->resetPage();
    }

    public function showListing(int $listingId): void
    {
        $this->authorizeInventory();
        $this->selectedListingId = $this->inventoryQuery()->whereKey($listingId)->value('id');
        abort_if(! $this->selectedListingId, 404);
        $this->changeError = '';
        $this->detailTab = 'info';
        $this->resetAccessState();
        $listing = $this->inventoryQuery()->whereKey($this->selectedListingId)->firstOrFail();
        NovaAuditLog::query()->create([
            'actor_user_id' => auth()->id(),
            'event' => 'listing.inventory_viewed',
            'subject_type' => RealEstateListing::class,
            'subject_id' => $listing->id,
            'reason' => 'inventory_detail_viewed',
            'new_values' => ['listing_code' => $listing->code, 'listing_title' => $listing->title],
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    public function setDetailTab(string $tab): void
    {
        $this->authorizeInventory();
        if (in_array($tab, ['info', 'images', 'legal', 'history'], true)) $this->detailTab = $tab;
    }

    public function closeListing(): void
    {
        $this->authorizeInventory();
        $this->selectedListingId = null;
        $this->showChangeRequest = false;
        $this->resetAccessState();
    }

    private function resetAccessState(): void
    {
        $this->showAccessRequest = false;
        $this->contact = null;
        $this->accessMessage = '';
        $this->accessError = '';
        $this->accessPermission = 'contact.view';
        $this->accessForm = ['duration' => 240, 'purpose' => 'introduce_customer', 'reason' => ''];
    }

    public function openAccessRequest(string $permission = 'contact.view'): void
    {
        $this->authorizeInventory();
        abort_unless($this->selectedListingId && array_key_exists($permission, NovaAccessService::PERMISSIONS), 404);
        $this->resetValidation();
        $this->accessError = '';
        $this->accessPermission = $permission;
        $this->accessForm['duration'] = $permission === 'document.view' ? 120 : 240;
        $this->showAccessRequest = true;
    }

    public function submitAccessRequest(NovaAccessService $service): void
    {
        $this->authorizeInventory();
        abort_unless($this->selectedListingId, 404);
        $this->validate([
            'accessForm.duration' => ['required', 'integer', 'in:' . implode(',', array_keys($this->accessPermission === 'document.view' ? NovaAccessService::DOCUMENT_DURATIONS : NovaAccessService::DURATIONS))],
            'accessForm.purpose' => ['required', 'in:' . implode(',', array_keys(NovaAccessService::PURPOSES))],
            'accessForm.reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'accessForm.duration.required' => 'Vui lòng chọn thời hạn xem.', 'accessForm.duration.integer' => 'Thời hạn xem không hợp lệ.', 'accessForm.duration.in' => 'Thời hạn xem không hợp lệ.',
            'accessForm.purpose.required' => 'Vui lòng chọn mục đích sử dụng.', 'accessForm.purpose.in' => 'Mục đích sử dụng không hợp lệ.',
            'accessForm.reason.required' => 'Vui lòng nêu lý do cụ thể.', 'accessForm.reason.min' => 'Lý do cần có ít nhất 10 ký tự để Admin cân nhắc.',
            'accessForm.reason.max' => 'Lý do không được vượt quá 1000 ký tự.',
        ]);
        try {
            $service->request(auth()->user(), (int) $this->selectedListingId, (int) $this->accessForm['duration'], $this->accessForm['purpose'], $this->accessForm['reason'], $this->accessPermission);
            $this->showAccessRequest = false;
            $this->accessForm['reason'] = '';
            $this->accessMessage = 'Đã gửi yêu cầu. Admin sẽ duyệt và bạn nhận thông báo khi có kết quả.';
        } catch (AuthorizationException $exception) { $this->accessError = $exception->getMessage(); }
        catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                if ($field === 'accessRequest') $this->accessError = $messages[0]; else $this->addError($field, $messages[0]);
            }
        }
    }

    public function cancelAccessRequest(int $requestId, NovaAccessService $service): void
    {
        $this->authorizeInventory();
        try {
            $service->cancel(auth()->user(), $requestId);
            $this->accessMessage = 'Đã hủy yêu cầu.';
        } catch (AuthorizationException $exception) { abort(403, $exception->getMessage()); }
        catch (ValidationException $exception) { $this->accessError = collect($exception->errors())->flatten()->first(); }
    }

    public function revealContact(NovaAccessService $service): void
    {
        $this->authorizeInventory();
        abort_unless($this->selectedListingId, 404);
        try {
            $this->contact = $service->revealContact(auth()->user(), (int) $this->selectedListingId);
            $this->accessError = '';
        } catch (AuthorizationException $exception) { $this->contact = null; $this->accessError = $exception->getMessage(); }
    }

    public function hideContact(): void
    {
        $this->contact = null;
    }

    public function openChangeRequest(): void
    {
        $this->authorizeInventory();
        $listing = $this->inventoryQuery()->whereKey($this->selectedListingId)->firstOrFail();
        if (! $this->canProposeChanges($listing)) {
            $this->changeError = 'Sản phẩm nằm ngoài phạm vi nguồn hàng được giao cho bạn.';
            return;
        }
        $workflow = $listing->novaWorkflow;
        if (NovaListingChangeRequest::query()->where('listing_id', $listing->id)->where('status', 'pending')->exists()) {
            $this->changeError = 'Sản phẩm đang có yêu cầu chỉnh sửa chờ Admin duyệt.';
            return;
        }
        $this->changeForm = ['title' => $listing->title, 'description' => $listing->description ?? '', 'legal_status' => $workflow?->legal_status ?? '', 'area' => $listing->area, 'asking_price' => $listing->price, 'price_unit' => $listing->price_unit, 'video_link' => $listing->youtube_link ?? ''];
        $this->reset(['changeMedia', 'changeReason']);
        $this->resetValidation();
        $this->changeError = '';
        $this->showChangeRequest = true;
    }

    public function submitChangeRequest(NovaListingChangeRequestService $service): void
    {
        $this->authorizeInventory();
        $this->validate([
            'changeForm.title' => ['required', 'string', 'min:8', 'max:255'],
            'changeForm.description' => ['nullable', 'string', 'max:10000'],
            'changeForm.legal_status' => ['nullable', 'string', 'max:80'],
            'changeForm.area' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'changeForm.asking_price' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'changeForm.price_unit' => ['required', 'in:Tỷ,Triệu,VND'],
            'changeForm.video_link' => ['nullable', 'url', 'max:2048'],
            'changeReason' => ['required', 'string', 'min:5', 'max:1000'],
            'changeMedia' => ['array', 'max:10'], 'changeMedia.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4', 'max:20480'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'min.string' => ':attribute cần có ít nhất :min ký tự.',
            'max.string' => ':attribute không được vượt quá :max ký tự.',
            'numeric' => ':attribute phải là số hợp lệ.',
            'url' => ':attribute cần là một liên kết hợp lệ.',
            'in' => 'Giá trị :attribute không hợp lệ.',
            'min.numeric' => ':attribute cần lớn hơn hoặc bằng :min.',
            'max.numeric' => ':attribute không được lớn hơn :max.',
            'max.array' => 'Chỉ được tải lên tối đa :max tệp.',
            'max.file' => 'Mỗi tệp không được vượt quá :max kilobyte.',
            'mimes' => 'Tệp cần có định dạng: :values.',
        ], [
            'changeForm.title' => 'tiêu đề', 'changeForm.description' => 'mô tả',
            'changeForm.legal_status' => 'tình trạng pháp lý', 'changeForm.area' => 'diện tích đất',
            'changeForm.asking_price' => 'giá chào', 'changeForm.price_unit' => 'đơn vị giá',
            'changeForm.video_link' => 'liên kết video', 'changeReason' => 'lý do đề xuất',
            'changeMedia' => 'ảnh hoặc video bổ sung', 'changeMedia.*' => 'tệp ảnh hoặc video',
        ]);
        $paths = [];
        try {
            foreach ($this->changeMedia as $file) $paths[] = $file->store('nova/listing-changes/' . now()->format('Y/m'), 'local');
            $service->submit(auth()->user(), (int) $this->selectedListingId, $this->changeForm, $this->changeReason, $paths);
            $this->showChangeRequest = false;
            $this->changeMessage = 'Đã gửi đề xuất chỉnh sửa. Sản phẩm chỉ cập nhật sau khi Admin duyệt.';
            $this->reset(['changeMedia', 'changeReason']);
        } catch (AuthorizationException $exception) { $this->changeError = $exception->getMessage(); }
        catch (ValidationException $exception) {
            foreach ($paths as $path) Storage::disk('local')->delete($path);
            foreach ($exception->errors() as $field => $messages) $this->addError(str_starts_with($field, 'changeForm.') ? $field : $field, $messages[0]);
        }
    }

    public function reviewChangeRequest(int $requestId, string $decision, NovaListingChangeRequestService $service): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
        $this->validate(['reviewNote' => [$decision === 'reject' ? 'required' : 'nullable', 'string', 'min:5', 'max:1000']]);
        try {
            if ($decision === 'approve') $service->approve(auth()->user(), $requestId, $this->reviewNote);
            elseif ($decision === 'reject') $service->reject(auth()->user(), $requestId, $this->reviewNote);
            else abort(404);
            $this->reviewNote = '';
            $this->changeMessage = $decision === 'approve' ? 'Đã duyệt đề xuất chỉnh sửa.' : 'Đã từ chối đề xuất chỉnh sửa.';
        } catch (AuthorizationException $exception) { abort(403, $exception->getMessage()); }
        catch (ValidationException $exception) { foreach ($exception->errors() as $field => $messages) $this->addError($field, $messages[0]); }
    }

    public function render()
    {
        $this->authorizeInventory();

        $query = $this->filteredInventoryQuery();
        $listings = $query->orderByDesc('real_estate_listings.id')->paginate(12);
        $listings->getCollection()->each(function (RealEstateListing $listing): void {
            $valuation = $listing->novaValuations->first();
            $listing->setAttribute('nova_approved_price', $valuation ? (float) $valuation->amount : null);
            $listing->setAttribute('nova_preview_image', $this->imageUrl($listing->images[0] ?? null));
        });

        $selectedListing = $this->selectedListingId
            ? $this->inventoryQuery()->whereKey($this->selectedListingId)->firstOrFail()
            : null;
        $selectedImages = $selectedListing
            ? collect($selectedListing->images ?? [])->map(fn ($path) => $this->imageUrl($path))->filter()->values()
            : collect();
        $selectedListing?->setAttribute('nova_approved_price', $selectedListing->novaValuations->first() ? (float) $selectedListing->novaValuations->first()->amount : null);
        $canProposeChange = $selectedListing ? $this->canProposeChanges($selectedListing) : false;

        // Protected owner contact: state is recomputed on every render, so an expired or revoked grant hides the number at once.
        $contactAccess = null;
        $documentAccess = null;
        if ($selectedListing) {
            $access = app(NovaAccessService::class);
            $actor = auth()->user();
            $direct = $selectedListing->novaWorkflow ? $access->hasDirectContactAccess($actor, $selectedListing->novaWorkflow) : false;
            $grant = $direct ? null : $access->activeGrant($actor, $selectedListing->id);
            $latest = ($direct || $grant) ? null : $access->latestRequest($actor, $selectedListing->id);
            $contactAccess = [
                'state' => $direct ? 'direct' : ($grant ? 'granted' : ($latest?->status === 'pending' ? 'pending' : 'locked')),
                'grant' => $grant, 'request' => $latest,
                'masked' => NovaAccessService::maskPhone($selectedListing->novaWorkflow?->owner_phone),
            ];
            if (! ($direct || $grant)) $this->contact = null;
            // Original papers have their own state: a contact grant does not open them.
            $docGrant = $direct ? null : $access->activeGrant($actor, $selectedListing->id, 'document.view');
            $docLatest = ($direct || $docGrant) ? null : $access->latestRequest($actor, $selectedListing->id, 'document.view');
            $documentAccess = [
                'state' => $direct ? 'direct' : ($docGrant ? 'granted' : ($docLatest?->status === 'pending' ? 'pending' : 'locked')),
                'grant' => $docGrant, 'request' => $docLatest,
            ];
        }

        $documentCount = $selectedListing ? count(NovaAccessService::documentPaths(NovaListingWorkflow::query()->where('listing_id', $selectedListing->id)->first(['id', 'media_paths']))) : 0;

        $scope = $this->inventoryQuery();
        $stats = [
            'total' => (clone $scope)->count(),
            'active' => (clone $scope)->where('is_sold', false)->count(),
            'sold' => (clone $scope)->where('is_sold', true)->count(),
            'rent' => (clone $scope)->whereIn('type', ['rent', 'Cho thuê'])->count(),
        ];
        // Milestones and change requests only; viewing logs and owner contact never appear in the history tab.
        $history = collect();
        if ($selectedListing) {
            $workflow = $selectedListing->novaWorkflow()->first();
            foreach ([['submitted_at', 'Nguồn được gửi vào hệ thống'], ['verified_at', 'Chuyên gia xác minh hồ sơ'], ['approved_at', 'Admin duyệt vào kho sản phẩm']] as [$column, $label]) {
                if ($workflow?->{$column}) $history->push(['at' => $workflow->{$column}, 'label' => $label, 'note' => null, 'tone' => 'ok']);
            }
            $valuation = $selectedListing->novaValuations->first();
            if ($valuation?->reviewed_at) $history->push(['at' => $valuation->reviewed_at, 'label' => 'Giá cuối được duyệt', 'note' => number_format((float) $valuation->amount, 0, ',', '.') . ' đ', 'tone' => 'ok']);
            NovaListingChangeRequest::query()->with('requester:id,name')->where('listing_id', $selectedListing->id)->latest()->limit(10)->get()->each(function ($change) use ($history): void {
                $label = ['pending' => 'Đề xuất chỉnh sửa đang chờ duyệt', 'approved' => 'Đề xuất chỉnh sửa được duyệt', 'rejected' => 'Đề xuất chỉnh sửa bị từ chối'][$change->status] ?? 'Đề xuất chỉnh sửa';
                $history->push(['at' => $change->reviewed_at ?? $change->created_at, 'label' => $label, 'note' => 'Bởi ' . ($change->requester?->name ?? '—') . ($change->review_note ? ' · ' . $change->review_note : ''), 'tone' => $change->status === 'rejected' ? 'warn' : ($change->status === 'pending' ? 'wait' : 'ok')]);
            });
            $history = $history->sortByDesc('at')->values();
        }

        $provinces = $this->inventoryQuery()->whereNotNull('province_name')->distinct()->orderBy('province_name')->pluck('province_name');
        $pendingChanges = auth()->user()->hasNovaRole(['admin'])
            ? NovaListingChangeRequest::query()->with(['listing', 'requester'])->where('status', 'pending')->latest()->get()
            : collect();

        return view('livewire.nova.inventory-desk', compact('listings', 'provinces', 'selectedListing', 'selectedImages', 'pendingChanges', 'canProposeChange', 'contactAccess', 'documentAccess', 'stats', 'history', 'documentCount'))
            ->layout('components.layouts.nova', ['title' => 'Kho bất động sản']);
    }

    private function inventoryQuery()
    {
        return RealEstateListing::query()
            ->novaInventory()
            // unit_code and negotiable_price are deliberately not selected: they never appear in inventory screens.
            ->with(['novaApartment:id,listing_id,project_name,tower,unit_type,net_area,gross_area,floor_level,balcony_direction,view_type,red_book,sale_contract,ownership_term,mortgage_status'])
            ->with(['novaWorkflow:id,listing_id,construction_area,usable_area,land_type,source_user_id,entered_by_user_id,owner_user_id,legal_status'])
            ->with(['novaValuations' => fn ($query) => $query
                ->where('valuation_type', 'approved_final')
                ->where('status', 'approved')
                ->reorder()
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id')]);
    }

    private function filteredInventoryQuery()
    {
        $query = $this->inventoryQuery();

        if ($this->availability === 'active') $query->where('is_sold', false);
        elseif ($this->availability === 'sold') $query->where('is_sold', true);

        if ($this->propertyType !== '') $query->where('property_type', $this->propertyType);
        if ($this->transactionType === 'sale') $query->whereIn('type', ['sale', 'Cần bán', 'Bán']);
        elseif ($this->transactionType === 'rent') $query->whereIn('type', ['rent', 'Cho thuê']);
        if ($this->province !== '') $query->where('province_name', $this->province);

        $term = trim($this->search);
        if ($term !== '') {
            $query->where(fn ($where) => $where
                ->where('title', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('province_name', 'like', "%{$term}%")
                ->orWhere('district_name', 'like', "%{$term}%")
                ->orWhere('ward_name', 'like', "%{$term}%"));
        }

        $priceSql = '(select nv.amount from nova_valuations nv where nv.listing_id = real_estate_listings.id and nv.valuation_type = ? and nv.status = ? order by nv.reviewed_at desc, nv.id desc limit 1)';
        if ($this->minPrice !== '' && is_numeric($this->minPrice)) {
            $query->whereRaw($priceSql . ' >= ?', ['approved_final', 'approved', (float) $this->minPrice]);
        }
        if ($this->maxPrice !== '' && is_numeric($this->maxPrice)) {
            $query->whereRaw($priceSql . ' <= ?', ['approved_final', 'approved', (float) $this->maxPrice]);
        }

        return $query;
    }

    private function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') return null;
        $path = trim($path);

        if (preg_match('/^https?:\/\//i', $path)) return $path;
        if (str_starts_with($path, '/storage/')) return $path;
        if (Storage::disk('public')->exists($path)) return Storage::disk('public')->url($path);

        return null;
    }

    private function authorizeInventory(): void
    {
        abort_unless(auth()->user()?->hasNovaRole([
            'admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant',
        ]) && auth()->user()->hasVerifiedNovaSession(), 403);
    }

    private function canProposeChanges(RealEstateListing $listing): bool
    {
        $actor = auth()->user();
        if (! $actor || ! $actor->hasVerifiedNovaSession() || ! $actor->hasNovaRole(['team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])) return false;
        $workflow = $listing->novaWorkflow;
        if (! $workflow) return false;
        $allowedIds = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $allowedIds = array_merge($allowedIds, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert')
                ->where('status', 'active')->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        return (bool) array_intersect($allowedIds, array_filter([
            (int) $workflow->source_user_id, (int) $workflow->entered_by_user_id, (int) $workflow->owner_user_id,
        ]));
    }
}
