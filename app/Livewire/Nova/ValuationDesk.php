<?php

namespace App\Livewire\Nova;

use App\Models\NovaListingWorkflow;
use App\Models\NovaPriceReference;
use App\Models\NovaStaffRelationship;
use App\Models\NovaValuation;
use App\Services\NovaValuationService;
use App\Services\NovaPriceReferenceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ValuationDesk extends Component
{
    public string $tab = 'queue';

    public bool $showProposalForm = false;
    public bool $showEstimateForm = false;
    public ?int $estimateWorkflowId = null;
    public string $valuationDate = '';
    public array $estimateReferenceIds = [];
    public array $estimateWeights = [];
    public array $estimateAdjustments = [];
    public array $estimateComparabilityReasons = [];
    public string $estimateConclusion = '';
    public ?int $selectedWorkflowId = null;
    public string $amount = '';
    public string $amountUnit = 'Tỷ';
    public string $rationale = '';
    public string $source = '';
    public array $selectedReferenceIds = [];
    public ?int $decisionProposalId = null;
    public string $decisionReason = '';
    public string $successMessage = '';
    public bool $showReferenceForm = false;
    public ?int $verifyingReferenceId = null;
    public string $referenceReviewReason = '';
    public array $referenceForm = [
        'reference_type' => 'verified_transaction',
        'province_name' => '', 'district_name' => '', 'ward_name' => '',
        'street_name' => '', 'street_segment' => '', 'property_type' => 'Nhà phố',
        'land_type' => '', 'position' => '', 'is_corner_lot' => false,
        'land_area' => '', 'front_width' => '', 'construction_area' => '',
        'house_condition' => '', 'total_price' => '', 'observed_at' => '',
        'source' => '', 'source_party' => '', 'evidence_url' => '', 'notes' => '',
    ];

    public function mount(): void
    {
        $this->authorizeValuation();
    }

    public function render()
    {
        $this->authorizeValuation();
        $workflows = $this->scopedQueue()->with(['listing', 'sourceUser', 'enteredBy', 'owner'])->latest('verified_at')->get();
        $listingIds = $workflows->pluck('listing_id')->map(fn ($id) => (int) $id)->all();
        $valuations = NovaValuation::query()
            ->whereIn('listing_id', $listingIds ?: [0])
            ->with(['createdBy', 'reviewedBy'])
            ->latest()
            ->get()
            ->groupBy('listing_id');
        $referenceUserIds = auth()->user()->hasNovaRole(['admin'])
            ? NovaPriceReference::query()->where('verification_status', 'unverified')->pluck('created_by_user_id')->map(fn ($id) => (int) $id)->all()
            : $this->allowedExpertUserIds();
        $references = NovaPriceReference::query()
            ->with(['createdBy', 'verifiedBy'])
            ->where(fn ($query) => $query
                ->where('verification_status', 'verified')
                ->orWhereIn('created_by_user_id', $referenceUserIds))
            ->latest('observed_at')->latest('id')->limit(30)->get();
        $comparablesByListing = $workflows->mapWithKeys(function ($workflow) {
            return [(int) $workflow->listing_id => app(NovaPriceReferenceService::class)->comparablesForListing($workflow->listing)];
        });
        $verifiedTransactionsByListing = $workflows->mapWithKeys(function ($workflow) {
            return [(int) $workflow->listing_id => app(NovaPriceReferenceService::class)->comparablesForListing($workflow->listing, 'verified_transaction', 50)];
        });

        return view('livewire.nova.valuation-desk', [
            'workflows' => $workflows,
            'valuationsByListing' => $valuations,
            'proposalCount' => $valuations->flatten(1)->where('valuation_type', 'expert_proposal')->where('status', 'proposed')->count(),
            'references' => $references,
            'verifiedReferenceCount' => $references->where('verification_status', 'verified')->count(),
            'pendingReferenceCount' => $references->where('verification_status', 'unverified')->count(),
            'comparablesByListing' => $comparablesByListing,
            'verifiedTransactionsByListing' => $verifiedTransactionsByListing,
        ])->layout('components.layouts.nova', ['title' => 'Định giá']);
    }

    public function beginProposal(int $workflowId): void
    {
        $workflow = $this->scopedQueue()->findOrFail($workflowId);
        $this->selectedWorkflowId = $workflow->id;
        $this->amount = '';
        $this->amountUnit = 'Tỷ';
        $this->rationale = '';
        $this->source = '';
        $this->selectedReferenceIds = [];
        $this->resetValidation();
        $this->showProposalForm = true;
    }

    public function submitProposal(NovaValuationService $service): void
    {
        $this->authorizeValuation();
        $this->validate([
            'selectedWorkflowId' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:' . ($this->amountUnit === 'VND' ? '9999999999999999.99' : '1000000')],
            'amountUnit' => ['required', 'in:Tỷ,Triệu,VND'],
            'rationale' => ['required', 'string', 'min:5', 'max:4000'],
            'source' => ['nullable', 'string', 'max:255'],
            'selectedReferenceIds' => ['array', 'max:5'],
            'selectedReferenceIds.*' => ['integer', 'distinct'],
        ]);

        $workflow = $this->scopedQueue()->findOrFail($this->selectedWorkflowId);
        $factor = match ($this->amountUnit) {
            'Tỷ' => 1_000_000_000,
            'Triệu' => 1_000_000,
            default => 1,
        };
        $amountVnd = number_format(round((float) $this->amount * $factor, 2), 2, '.', '');

        try {
            $evidence = app(NovaPriceReferenceService::class)->comparableEvidence($workflow->listing, $this->selectedReferenceIds);
            $service->propose(auth()->user(), (int) $workflow->listing_id, 'expert_proposal', $amountVnd, trim($this->rationale), trim($this->source) ?: null, $evidence);
            $this->showProposalForm = false;
            $this->successMessage = 'Đã gửi đề xuất giá kèm căn cứ. Giá chào của hồ sơ không bị thay đổi.';
            $this->reset(['selectedWorkflowId', 'amount', 'rationale', 'source', 'selectedReferenceIds']);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function generateReferenceEstimate(int $workflowId, NovaPriceReferenceService $references): void
    {
        $this->authorizeValuation();
        $workflow = $this->scopedQueue()->with('listing')->findOrFail($workflowId);
        $comps = $references->comparablesForListing($workflow->listing, 'verified_transaction', 50)
            ->filter(fn ($reference) => trim((string) $reference->source_party) !== '')
            ->unique(fn ($reference) => mb_strtolower(trim($reference->source_party)))
            ->take(5)->values();
        if ($comps->count() < 3) {
            $this->addError('estimate', 'Cần ít nhất 3 giao dịch phù hợp có khai báo 3 cá nhân/tổ chức nguồn khác nhau.');
            return;
        }

        $this->estimateWorkflowId = $workflow->id;
        $this->valuationDate = today()->toDateString();
        $this->estimateReferenceIds = $comps->take(3)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->estimateWeights = [
            $this->estimateReferenceIds[0] => '33.33',
            $this->estimateReferenceIds[1] => '33.33',
            $this->estimateReferenceIds[2] => '33.34',
        ];
        $factors = ['legal_status', 'transaction_conditions', 'location', 'land_type', 'land_area_shape', 'frontage_access', 'construction_condition', 'other'];
        foreach ($this->estimateReferenceIds as $referenceId) {
            $this->estimateComparabilityReasons[$referenceId] = '';
            foreach ($factors as $factor) {
                $this->estimateAdjustments[$referenceId][$factor] = ['absolute' => '0', 'percent' => '0', 'rationale' => ''];
            }
        }
        $this->estimateConclusion = '';
        $this->resetValidation();
        $this->showEstimateForm = true;
    }

    public function updatedEstimateReferenceIds(): void
    {
        foreach ($this->estimateReferenceIds as $referenceId) {
            $referenceId = (int) $referenceId;
            $this->estimateWeights[$referenceId] ??= '0';
            $this->estimateComparabilityReasons[$referenceId] ??= '';
            foreach (['legal_status', 'transaction_conditions', 'location', 'land_type', 'land_area_shape', 'frontage_access', 'construction_condition', 'other'] as $factor) {
                $this->estimateAdjustments[$referenceId][$factor] ??= ['absolute' => '0', 'percent' => '0', 'rationale' => ''];
            }
        }
    }

    public function submitReferenceEstimate(NovaValuationService $service, NovaPriceReferenceService $references): void
    {
        $this->authorizeValuation();
        $this->validate([
            'estimateWorkflowId' => ['required', 'integer'],
            'valuationDate' => ['required', 'date', 'before_or_equal:today'],
            'estimateReferenceIds' => ['required', 'array', 'min:3', 'max:5'],
            'estimateReferenceIds.*' => ['required', 'integer', 'distinct'],
            'estimateConclusion' => ['required', 'string', 'min:20', 'max:3000'],
        ]);
        $weightTotal = 0.0;
        $factorKeys = ['legal_status', 'transaction_conditions', 'location', 'land_type', 'land_area_shape', 'frontage_access', 'construction_condition', 'other'];
        $rules = [];
        foreach ($this->estimateReferenceIds as $id) {
            $rules["estimateWeights.$id"] = ['required', 'numeric', 'gt:0', 'max:100'];
            $weightTotal += (float) ($this->estimateWeights[$id] ?? 0);
            $rules["estimateComparabilityReasons.$id"] = ['required', 'string', 'min:10', 'max:1000'];
            foreach ($factorKeys as $factor) {
                $rules["estimateAdjustments.$id.$factor.absolute"] = ['required', 'numeric'];
                $rules["estimateAdjustments.$id.$factor.percent"] = ['required', 'numeric', 'gt:-100'];
                $rules["estimateAdjustments.$id.$factor.rationale"] = ['required', 'string', 'min:5', 'max:1000'];
            }
        }
        $this->validate($rules);
        if (abs($weightTotal - 100) > 0.01) {
            $this->addError('estimateWeights', 'Tổng trọng số các tài sản so sánh phải bằng 100%.');
            return;
        }

        try {
            $workflow = $this->scopedQueue()->with('listing')->findOrFail($this->estimateWorkflowId);
            $service->createReferenceEstimate(auth()->user(), $workflow->id, $this->estimateReferenceIds, $this->estimateWeights, $this->estimateAdjustments, $this->estimateComparabilityReasons, $this->valuationDate, $this->estimateConclusion, $references);
            $this->showEstimateForm = false;
            $this->successMessage = 'Đã lưu kết quả so sánh có điều chỉnh, trọng số và kiểm soát 15%. Đây vẫn là căn cứ tham khảo, chưa phải giá cuối.';
            $this->reset(['estimateWorkflowId', 'valuationDate', 'estimateReferenceIds', 'estimateWeights', 'estimateAdjustments', 'estimateComparabilityReasons', 'estimateConclusion']);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function beginDecision(int $proposalId): void
    {
        $proposal = $this->scopedProposals()->findOrFail($proposalId);
        abort_unless($proposal->status === 'proposed', 409);
        abort_if((int) $proposal->created_by_user_id === (int) auth()->id(), 403, 'Người đề xuất không được tự duyệt giá.');
        $this->decisionProposalId = $proposal->id;
        $this->decisionReason = '';
        $this->resetValidation();
    }

    public function approveProposal(NovaValuationService $service): void
    {
        $this->decideProposal($service, true);
    }

    public function rejectProposal(NovaValuationService $service): void
    {
        $this->decideProposal($service, false);
    }

    public function cancelDecision(): void
    {
        $this->reset(['decisionProposalId', 'decisionReason']);
        $this->resetValidation();
    }

    public function openReferenceForm(): void
    {
        $this->authorizeValuation();
        $this->tab = 'references';
        $this->showReferenceForm = true;
        $this->resetValidation();
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, ['queue', 'references'], true)) {
            $this->tab = $tab;
        }
    }

    public function saveReference(NovaPriceReferenceService $service): void
    {
        $this->authorizeValuation();
        $this->validate([
            'referenceForm.reference_type' => ['required', 'in:verified_transaction,government_rate,market_asking'],
            'referenceForm.province_name' => ['required', 'string', 'max:100'],
            'referenceForm.district_name' => ['required', 'string', 'max:100'],
            'referenceForm.ward_name' => ['required', 'string', 'max:100'],
            'referenceForm.street_name' => ['nullable', 'string', 'max:255'],
            'referenceForm.street_segment' => ['nullable', 'string', 'max:255'],
            'referenceForm.property_type' => ['required', 'string', 'max:80'],
            'referenceForm.land_type' => ['nullable', 'string', 'max:80'],
            'referenceForm.position' => ['nullable', 'integer', 'between:1,4'],
            'referenceForm.is_corner_lot' => ['boolean'],
            'referenceForm.land_area' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'referenceForm.front_width' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'referenceForm.construction_area' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'referenceForm.house_condition' => ['nullable', 'string', 'max:80'],
            'referenceForm.total_price' => ['required', 'numeric', 'gt:0', 'max:9999999999999999.99'],
            'referenceForm.observed_at' => ['required', 'date', 'before_or_equal:today'],
            'referenceForm.source' => ['required', 'string', 'min:3', 'max:255'],
            'referenceForm.source_party' => ['required_if:referenceForm.reference_type,verified_transaction', 'nullable', 'string', 'min:2', 'max:180'],
            'referenceForm.evidence_url' => ['nullable', 'url', 'max:2048'],
            'referenceForm.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $service->record(auth()->user(), $this->referenceForm);
            $this->showReferenceForm = false;
            $this->successMessage = 'Đã lưu dữ liệu tham chiếu ở trạng thái chưa kiểm chứng.';
            $this->referenceForm = [
                'reference_type' => 'verified_transaction',
                'province_name' => '', 'district_name' => '', 'ward_name' => '',
                'street_name' => '', 'street_segment' => '', 'property_type' => 'Nhà phố',
                'land_type' => '', 'position' => '', 'is_corner_lot' => false,
                'land_area' => '', 'front_width' => '', 'construction_area' => '',
                'house_condition' => '', 'total_price' => '', 'observed_at' => '',
                'source' => '', 'source_party' => '', 'evidence_url' => '', 'notes' => '',
            ];
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    public function beginReferenceVerification(int $referenceId): void
    {
        abort_unless(auth()->user()->hasNovaRole(['team_lead_expert', 'admin']), 403);
        $this->tab = 'references';
        $reference = NovaPriceReference::query()->where('verification_status', 'unverified')
            ->whereIn('created_by_user_id', $this->reviewableReferenceOwnerIds())
            ->findOrFail($referenceId);
        abort_if((int) $reference->created_by_user_id === (int) auth()->id(), 403);
        $this->verifyingReferenceId = $reference->id;
        $this->referenceReviewReason = '';
        $this->resetValidation();
    }

    public function verifyReference(NovaPriceReferenceService $service): void
    {
        $this->authorizeValuation();
        $this->validate([
            'verifyingReferenceId' => ['required', 'integer'],
            'referenceReviewReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        try {
            $service->verify(auth()->user(), $this->verifyingReferenceId, trim($this->referenceReviewReason));
            $this->reset(['verifyingReferenceId', 'referenceReviewReason']);
            $this->successMessage = 'Đã kiểm chứng dữ liệu giá tham chiếu và ghi người duyệt.';
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    private function reviewableReferenceOwnerIds(): array
    {
        $actor = auth()->user();
        if ($actor->hasNovaRole(['admin'])) {
            return NovaPriceReference::query()->where('verification_status', 'unverified')->pluck('created_by_user_id')->map(fn ($id) => (int) $id)->all();
        }
        return NovaStaffRelationship::query()
            ->where('manager_user_id', $actor->id)
            ->where('branch', 'expert')
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all();
    }

    private function decideProposal(NovaValuationService $service, bool $approve): void
    {
        $this->authorizeValuation();
        $this->validate([
            'decisionProposalId' => ['required', 'integer'],
            'decisionReason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $proposal = $this->scopedProposals()->findOrFail($this->decisionProposalId);

        try {
            if ($approve) {
                $service->approveFinal(auth()->user(), $proposal->id, trim($this->decisionReason));
                $this->successMessage = 'Đã duyệt giá cuối. Giá chào ban đầu được giữ nguyên; hồ sơ vẫn cần bước duyệt sản phẩm.';
            } else {
                $service->rejectProposal(auth()->user(), $proposal->id, trim($this->decisionReason));
                $this->successMessage = 'Đã trả đề xuất giá về trạng thái chưa duyệt và lưu lý do.';
            }
            $this->cancelDecision();
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }
    }

    private function scopedQueue()
    {
        return NovaListingWorkflow::query()
            ->where('status', 'pending_approval')
            ->whereNotNull('verified_at')
            ->whereIn('listing_id', function ($query) {
                $query->select('id')->from('real_estate_listings');
            })
            ->when(! auth()->user()->hasNovaRole(['admin']), function ($query) {
                $ids = $this->allowedExpertUserIds();
                $query->where(function ($scope) use ($ids) {
                    $scope->whereIn('source_user_id', $ids)
                        ->orWhereIn('entered_by_user_id', $ids)
                        ->orWhereIn('owner_user_id', $ids);
                });
            });
    }

    private function scopedProposals()
    {
        $listingIds = $this->scopedQueue()->select('listing_id');

        return NovaValuation::query()
            ->whereIn('listing_id', $listingIds)
            ->where('valuation_type', 'expert_proposal');
    }

    private function allowedExpertUserIds(): array
    {
        $actor = auth()->user();
        $ids = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_expert'])) {
            $ids = array_merge($ids, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', 'expert')
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }

        return array_values(array_unique($ids));
    }

    private function authorizeValuation(): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['expert', 'team_lead_expert', 'admin']), 403);
        abort_unless(auth()->user()?->hasVerifiedNovaSession(), 403);
    }
}
