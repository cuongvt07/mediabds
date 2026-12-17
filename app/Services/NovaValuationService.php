<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffRelationship;
use App\Models\NovaValuation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NovaValuationService
{
    /** Calculate a standards-guided comparison estimate from a reviewed adjustment matrix. */
    public function createReferenceEstimate(User $actor, int $workflowId, array $referenceIds, array $weights, array $adjustments, array $comparabilityReasons, string $valuationDate, string $conclusion, NovaPriceReferenceService $references): NovaValuation
    {
        $this->assertRole($actor, ['expert', 'team_lead_expert', 'admin']);

        $factorGroups = [
            'legal_status' => 'legal_transaction', 'transaction_conditions' => 'legal_transaction',
            'location' => 'economic_technical', 'land_type' => 'economic_technical',
            'land_area_shape' => 'economic_technical', 'frontage_access' => 'economic_technical',
            'construction_condition' => 'economic_technical', 'other' => 'economic_technical',
        ];
        $ids = collect($referenceIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->count() < 3 || $ids->count() > 5 || $ids->count() !== count($referenceIds)) {
            throw ValidationException::withMessages(['estimate' => 'Chọn từ 3 đến 5 tài sản so sánh khác nhau.']);
        }
        if (mb_strlen(trim($conclusion)) < 20) {
            throw ValidationException::withMessages(['conclusion' => 'Ghi căn cứ chọn trọng số và kết luận giá (tối thiểu 20 ký tự).']);
        }
        try {
            $asOfDate = Carbon::createFromFormat('!Y-m-d', $valuationDate);
        } catch (\Throwable) {
            $asOfDate = null;
        }
        if (! $asOfDate || $asOfDate->toDateString() !== $valuationDate || $asOfDate->isAfter(today())) {
            throw ValidationException::withMessages(['valuationDate' => 'Ngày thẩm định không hợp lệ hoặc nằm trong tương lai.']);
        }

        return DB::transaction(function () use ($actor, $workflowId, $ids, $weights, $adjustments, $comparabilityReasons, $valuationDate, $conclusion, $references, $factorGroups) {
            $workflow = NovaListingWorkflow::query()->with('listing')->lockForUpdate()->findOrFail($workflowId);
            if ($workflow->status !== 'pending_approval' || ! $workflow->verified_at) {
                throw ValidationException::withMessages(['estimate' => 'Chỉ hồ sơ đã xác minh và đang chờ giá mới được tính tham khảo.']);
            }
            $this->assertWorkflowScope($actor, $workflow);

            $available = $references->comparablesForListing($workflow->listing, 'verified_transaction', 50)->keyBy('id');
            $comparables = $ids->map(fn ($id) => $available->get($id));
            if ($comparables->contains(null)) {
                throw ValidationException::withMessages(['estimate' => 'Có tài sản so sánh không còn phù hợp hoặc chưa được kiểm chứng.']);
            }
            $parties = $comparables->map(fn ($reference) => mb_strtolower(trim((string) $reference->source_party)))->filter()->values();
            if ($parties->count() !== $comparables->count() || $parties->unique()->count() !== $comparables->count()) {
                throw ValidationException::withMessages(['estimate' => 'Mỗi tài sản so sánh phải khai báo một cá nhân/tổ chức nguồn khác nhau.']);
            }

            $weightTotal = 0.0;
            $indications = [];
            foreach ($comparables as $reference) {
                $id = (int) $reference->id;
                $observedAt = $reference->observed_at?->toDateString();
                if (! $observedAt || $observedAt > $valuationDate) {
                    throw ValidationException::withMessages(['estimate' => 'Ngày quan sát của các mẫu phải có dữ liệu và không sau ngày thẩm định.']);
                }
                $weight = (float) ($weights[$id] ?? -1);
                if ($weight <= 0 || $weight > 100) {
                    throw ValidationException::withMessages(["weights.$id" => 'Trọng số mỗi mẫu phải lớn hơn 0% và không vượt quá 100%.']);
                }
                $weightTotal += $weight;
                $comparabilityReason = trim((string) ($comparabilityReasons[$id] ?? ''));
                if (mb_strlen($comparabilityReason) < 10) {
                    throw ValidationException::withMessages(["comparabilityReasons.$id" => 'Ghi căn cứ về mức độ tương đồng khu vực/thời điểm của mẫu.']);
                }
                $rows = $adjustments[$id] ?? [];
                $absoluteByGroup = ['legal_transaction' => 0.0, 'economic_technical' => 0.0];
                $grossAdjustment = 0.0;
                $adjustmentCount = 0;
                foreach ($factorGroups as $factor => $group) {
                    $row = $rows[$factor] ?? null;
                    if (! is_array($row) || ! is_numeric($row['absolute'] ?? null) || ! is_numeric($row['percent'] ?? null) || mb_strlen(trim((string) ($row['rationale'] ?? ''))) < 5) {
                        throw ValidationException::withMessages(["adjustments.$id.$factor.rationale" => 'Nhập điều chỉnh tuyệt đối, tỷ lệ và căn cứ từng yếu tố (ghi “không điều chỉnh” nếu tương đương).']);
                    }
                    if (! is_finite((float) $row['absolute'])) {
                        throw ValidationException::withMessages(["adjustments.$id.$factor.absolute" => 'Điều chỉnh số tiền không hợp lệ.']);
                    }
                    if (! is_finite((float) $row['percent']) || (float) $row['percent'] <= -100) {
                        throw ValidationException::withMessages(["adjustments.$id.$factor.percent" => 'Tỷ lệ điều chỉnh phải lớn hơn -100% và là số hợp lệ.']);
                    }
                    $absoluteByGroup[$group] += (float) $row['absolute'];
                    if ((float) $row['absolute'] != 0.0) {
                        $grossAdjustment += abs((float) $row['absolute']);
                        $adjustmentCount++;
                    }
                    if ((float) $row['percent'] != 0.0) $adjustmentCount++;
                }

                $unitPrice = (float) $reference->price_per_square_meter;
                $groupDetails = [];
                foreach (['legal_transaction', 'economic_technical'] as $group) {
                    $before = $unitPrice;
                    $unitPrice += $absoluteByGroup[$group];
                    $percentDeltas = [];
                    foreach ($factorGroups as $factor => $factorGroup) {
                        if ($factorGroup !== $group) continue;
                        $row = $rows[$factor];
                        $delta = $unitPrice * ((float) $row['percent'] / 100);
                        $unitPrice += $delta;
                        $grossAdjustment += abs($delta);
                        $percentDeltas[$factor] = round($delta, 2);
                    }
                    $groupDetails[$group] = ['before' => round($before, 2), 'absolute_adjustment' => round($absoluteByGroup[$group], 2), 'percentage_adjustment_amounts' => $percentDeltas, 'after' => round($unitPrice, 2)];
                }
                if (! is_finite($unitPrice) || $unitPrice <= 0) {
                    throw ValidationException::withMessages(["adjustments.$id" => 'Giá chỉ dẫn sau điều chỉnh phải lớn hơn 0.']);
                }
                $indications[] = [
                    'reference_id' => $id, 'source_party' => $reference->source_party, 'comparability_reason' => $comparabilityReason,
                    'base_unit_price_vnd_m2' => round((float) $reference->price_per_square_meter, 2),
                    'adjustments' => $rows, 'adjustment_sequence' => $groupDetails,
                    'gross_adjustment_vnd_m2' => round($grossAdjustment, 2),
                    'net_adjustment_vnd_m2' => round($unitPrice - (float) $reference->price_per_square_meter, 2),
                    'adjustment_count' => $adjustmentCount,
                    'indicated_unit_price_vnd_m2' => round($unitPrice, 2), 'weight_percent' => $weight,
                ];
            }
            if (abs($weightTotal - 100) > 0.01) {
                throw ValidationException::withMessages(['estimateWeights' => 'Tổng trọng số phải bằng 100%.']);
            }

            $meanIndication = collect($indications)->avg('indicated_unit_price_vnd_m2');
            foreach ($indications as &$indication) {
                $indication['deviation_from_mean_percent'] = round(abs($indication['indicated_unit_price_vnd_m2'] - $meanIndication) / $meanIndication * 100, 4);
            }
            unset($indication);
            $maxDeviation = collect($indications)->max('deviation_from_mean_percent');
            if ($maxDeviation > 15.000001) {
                throw ValidationException::withMessages(['estimate' => 'Không đạt nguyên tắc khống chế 15% giữa từng mức giá chỉ dẫn và mức trung bình. Rà soát mẫu hoặc căn cứ điều chỉnh.']);
            }

            $weightedUnitPrice = collect($indications)->sum(fn ($row) => $row['indicated_unit_price_vnd_m2'] * $row['weight_percent'] / 100);
            $amount = round($weightedUnitPrice * (float) $workflow->listing->area, 2);
            if (! is_finite($amount) || $amount <= 0 || $amount > 9999999999999999.99) {
                throw ValidationException::withMessages(['estimate' => 'Kết quả vượt giới hạn lưu trữ giá; rà soát diện tích và các điều chỉnh.']);
            }
            $evidence = [
                'method' => 'comparison_adjustments_tt32_2024_tt42_2024', 'valuation_date' => $valuationDate,
                'target_area_m2' => (string) $workflow->listing->area,
                'indicated_mean_vnd_m2' => round($meanIndication, 2), 'max_deviation_percent' => round($maxDeviation, 4),
                'conclusion_unit_price_vnd_m2' => round($weightedUnitPrice, 2), 'conclusion_reason' => trim($conclusion),
                'comparables' => $indications,
                'price_references' => $references->comparableEvidence($workflow->listing, $ids->all(), 'verified_transaction', 50)['price_references'],
            ];
            $valuation = NovaValuation::query()->create([
                'listing_id' => $workflow->listing_id, 'valuation_type' => 'comparison_estimate',
                'amount' => number_format($amount, 2, '.', ''), 'currency' => 'VND', 'status' => 'recorded',
                'created_by_user_id' => $actor->id,
                'source' => 'Phương pháp so sánh · TT32/2024/TT-BTC · TT42/2024/TT-BTC',
                'rationale' => trim($conclusion), 'evidence' => $evidence,
            ]);
            $this->audit($actor, 'valuation.comparison_estimate_created', $valuation, null, [
                'listing_id' => $workflow->listing_id, 'amount' => $valuation->amount,
                'comparable_ids' => $ids->all(), 'max_deviation_percent' => round($maxDeviation, 4),
                'method' => $evidence['method'],
            ], trim($conclusion));
            return $valuation;
        });
    }

    /** Submit a valuation recommendation; only expert-branch staff can propose prices. */
    public function propose(
        User $actor,
        int $listingId,
        string $valuationType,
        string $amount,
        string $rationale,
        ?string $source = null,
        array $evidence = []
    ): NovaValuation {
        $this->assertRole($actor, ['expert', 'team_lead_expert', 'admin']);

        if ($valuationType !== 'expert_proposal') {
            throw ValidationException::withMessages(['valuation_type' => 'Chỉ đề xuất định giá chuyên gia được tạo qua thao tác này.']);
        }

        if (! is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 9999999999999999.99) {
            throw ValidationException::withMessages(['amount' => 'Giá đề xuất phải lớn hơn 0.']);
        }
        if (mb_strlen(trim($rationale)) < 5) {
            throw ValidationException::withMessages(['rationale' => 'Cần ghi căn cứ đề xuất giá.']);
        }

        return DB::transaction(function () use ($actor, $listingId, $valuationType, $amount, $rationale, $source, $evidence) {
            $workflow = NovaListingWorkflow::query()->where('listing_id', $listingId)->lockForUpdate()->firstOrFail();
            if ($workflow->status !== 'pending_approval' || ! $workflow->verified_at) {
                throw ValidationException::withMessages(['listing' => 'Chỉ định giá sản phẩm đã xác minh và đang chờ giá cuối.']);
            }
            $this->assertWorkflowScope($actor, $workflow);

            $valuation = NovaValuation::query()->create([
                'listing_id' => $listingId,
                'valuation_type' => $valuationType,
                'amount' => $amount,
                'currency' => 'VND',
                'status' => $valuationType === 'expert_proposal' ? 'proposed' : 'recorded',
                'created_by_user_id' => $actor->id,
                'source' => $source,
                'rationale' => $rationale,
                'evidence' => $evidence,
            ]);

            $this->audit($actor, 'valuation.proposed', $valuation, null, [
                'listing_id' => $listingId,
                'valuation_type' => $valuationType,
                'amount' => $amount,
                'status' => $valuation->status,
            ], $rationale);

            return $valuation;
        });
    }

    /** Approve an expert proposal without overwriting the listing's legacy asking price. */
    public function approveFinal(User $actor, int $proposalId, string $reason): NovaValuation
    {
        $this->assertRole($actor, ['team_lead_expert', 'admin']);
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => 'Ghi rõ căn cứ duyệt giá cuối.']);
        }

        return DB::transaction(function () use ($actor, $proposalId, $reason) {
            $proposal = NovaValuation::query()->lockForUpdate()->findOrFail($proposalId);

            if ($proposal->valuation_type !== 'expert_proposal' || $proposal->status !== 'proposed') {
                throw ValidationException::withMessages(['proposal' => 'Đề xuất giá không còn ở trạng thái chờ duyệt.']);
            }

            if ((int) $proposal->created_by_user_id === (int) $actor->id) {
                throw new AuthorizationException('Người đề xuất không được tự duyệt giá của mình.');
            }

            $workflow = NovaListingWorkflow::query()->where('listing_id', $proposal->listing_id)->lockForUpdate()->firstOrFail();
            if ($workflow->status !== 'pending_approval' || ! $workflow->verified_at) {
                throw ValidationException::withMessages(['listing' => 'Hồ sơ không còn ở hàng đợi định giá.']);
            }
            $this->assertReviewerScope($actor, (int) $proposal->created_by_user_id);

            $oldProposal = ['status' => $proposal->status, 'reviewed_by_user_id' => $proposal->reviewed_by_user_id];

            $proposal->forceFill([
                'status' => 'approved',
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
            ])->save();
            $this->audit($actor, 'valuation.proposal_approved', $proposal, $oldProposal, [
                'status' => $proposal->status,
                'reviewed_by_user_id' => $proposal->reviewed_by_user_id,
                'reviewed_at' => $proposal->reviewed_at?->toIso8601String(),
            ], $reason);

            $final = NovaValuation::query()->create([
                'listing_id' => $proposal->listing_id,
                'valuation_type' => 'approved_final',
                'amount' => $proposal->amount,
                'currency' => $proposal->currency,
                'status' => 'approved',
                'created_by_user_id' => $proposal->created_by_user_id,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
                'effective_date' => today(),
                'source' => 'proposal:' . $proposal->id,
                'rationale' => $reason,
                'evidence' => ['proposal_id' => $proposal->id],
            ]);

            $this->audit($actor, 'valuation.approved_final', $final, null, [
                'listing_id' => $final->listing_id,
                'proposal_id' => $proposal->id,
                'amount' => $final->amount,
                'status' => $final->status,
            ], $reason);

            return $final;
        });
    }

    public function rejectProposal(User $actor, int $proposalId, string $reason): NovaValuation
    {
        $this->assertRole($actor, ['team_lead_expert', 'admin']);
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => 'Ghi rõ lý do chưa duyệt giá.']);
        }

        return DB::transaction(function () use ($actor, $proposalId, $reason) {
            $proposal = NovaValuation::query()->lockForUpdate()->findOrFail($proposalId);
            if ($proposal->valuation_type !== 'expert_proposal' || $proposal->status !== 'proposed') {
                throw ValidationException::withMessages(['proposal' => 'Đề xuất giá không còn chờ duyệt.']);
            }
            if ((int) $proposal->created_by_user_id === (int) $actor->id) {
                throw new AuthorizationException('Người đề xuất không được tự từ chối đề xuất của mình.');
            }

            $workflow = NovaListingWorkflow::query()->where('listing_id', $proposal->listing_id)->lockForUpdate()->firstOrFail();
            if ($workflow->status !== 'pending_approval' || ! $workflow->verified_at) {
                throw ValidationException::withMessages(['listing' => 'Hồ sơ không còn ở hàng đợi định giá.']);
            }
            $this->assertReviewerScope($actor, (int) $proposal->created_by_user_id);

            $old = ['status' => $proposal->status, 'reviewed_by_user_id' => $proposal->reviewed_by_user_id];
            $proposal->forceFill([
                'status' => 'rejected',
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
            ])->save();
            $this->audit($actor, 'valuation.proposal_rejected', $proposal, $old, [
                'status' => $proposal->status,
                'reviewed_by_user_id' => $proposal->reviewed_by_user_id,
            ], trim($reason));

            return $proposal;
        });
    }

    private function assertWorkflowScope(User $actor, NovaListingWorkflow $workflow): void
    {
        if ($actor->hasNovaRole(['admin'])) {
            return;
        }

        $ids = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_expert'])) {
            $ids = array_merge($ids, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', 'expert')
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }

        if (! array_intersect($ids, array_filter([
            (int) $workflow->source_user_id,
            (int) $workflow->entered_by_user_id,
            (int) $workflow->owner_user_id,
        ]))) {
            throw new AuthorizationException('Hồ sơ định giá nằm ngoài nhánh chuyên gia được giao.');
        }
    }

    private function assertReviewerScope(User $actor, int $proposerId): void
    {
        if ($actor->hasNovaRole(['admin'])) {
            return;
        }

        $managesProposer = NovaStaffRelationship::query()
            ->where('manager_user_id', $actor->id)
            ->where('staff_user_id', $proposerId)
            ->where('branch', 'expert')
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->exists();
        if (! $managesProposer) {
            throw new AuthorizationException('Chỉ được duyệt đề xuất của nhân sự nhánh chuyên gia do bạn quản lý.');
        }
    }

    private function assertRole(User $actor, array $roles): void
    {
        if (! $actor->hasNovaRole($roles) || ! $actor->hasVerifiedNovaSession()) {
            throw new AuthorizationException('Tài khoản không có quyền thực hiện thao tác định giá NOVA.');
        }
    }

    private function audit(User $actor, string $event, NovaValuation $valuation, ?array $old, array $new, ?string $reason): void
    {
        $request = request();
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'event' => $event,
            'subject_type' => NovaValuation::class,
            'subject_id' => $valuation->id,
            'reason' => $reason,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request ? $request->ip() : null,
            'user_agent' => $request ? $request->userAgent() : null,
            'created_at' => now(),
        ]);
    }
}
