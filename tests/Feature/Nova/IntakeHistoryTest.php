<?php

namespace Tests\Feature\Nova;

use App\Models\NovaValuation;
use App\Services\NovaListingWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class IntakeHistoryTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function form(array $over = []): array
    {
        return $over + [
            'title' => 'Nhà phố thử', 'transaction_type' => 'ban', 'property_type' => 'Nhà phố', 'province_name' => 'Hà Nội', 'district_name' => 'Cầu Giấy', 'ward_name' => 'Dịch Vọng',
            'land_area' => 50, 'front_width' => 4, 'road_width' => 6, 'floors' => 3, 'bedrooms' => 3, 'toilets' => 2, 'asking_price' => 5, 'price_unit' => 'Tỷ',
            'description' => 'Mô tả', 'video_link' => '', 'precise_address' => 'Số 1 ngõ thử', 'land_type' => '', 'construction_area' => '', 'usable_area' => '',
            'legal_status' => 'Sổ đỏ', 'legal_notes' => '', 'owner_name' => 'Chủ nhà', 'owner_phone' => '0912345678', 'source_user_id' => null, 'owner_user_id' => null, 'supplement_note' => 'Đã bổ sung',
        ];
    }

    public function test_a_resubmission_keeps_the_original_source_and_appends_the_price_history(): void
    {
        $lead = $this->staff('team_lead_ctv');
        $service = app(NovaListingWorkflowService::class);
        Carbon::setTestNow(now()->addHour()); // the verified session must not be in the future
        $workflow = $service->createIntake($lead, $this->form());
        $firstSubmitted = $workflow->submitted_at->toDateTimeString();
        $workflow->forceFill(['status' => 'needs_information'])->save();

        Carbon::setTestNow(now()->addHours(3));
        $other = $this->staff('ctv');
        $service->updateIntake($lead, $workflow->id, $this->form(['asking_price' => 6, 'source_user_id' => $other->id]));

        $workflow->refresh();
        $this->assertSame((int) $lead->id, (int) $workflow->source_user_id, 'the person who found the source must not change');
        $this->assertSame($firstSubmitted, $workflow->submitted_at->toDateTimeString(), 'first arrival time must not move');
        $this->assertSame('new_submitted', $workflow->status);

        $asking = NovaValuation::query()->where('listing_id', $workflow->listing_id)->where('valuation_type', 'asking')->orderBy('id')->get();
        $this->assertCount(2, $asking);
        $this->assertSame('superseded', $asking[0]->status);
        $this->assertSame('recorded', $asking[1]->status);
        $this->assertEquals(6_000_000_000, (float) $asking[1]->amount);
    }

    public function test_an_unchanged_price_does_not_add_a_history_row(): void
    {
        $lead = $this->staff('team_lead_ctv');
        $service = app(NovaListingWorkflowService::class);
        $workflow = $service->createIntake($lead, $this->form());
        $workflow->forceFill(['status' => 'needs_information'])->save();

        $service->updateIntake($lead, $workflow->id, $this->form(['title' => 'Nhà phố thử (đã sửa tiêu đề)']));

        $this->assertSame(1, NovaValuation::query()->where('listing_id', $workflow->listing_id)->where('valuation_type', 'asking')->count());
    }

    public function test_blank_owner_contact_from_a_locked_edit_keeps_the_stored_values(): void
    {
        $lead = $this->staff('team_lead_ctv');
        $service = app(NovaListingWorkflowService::class);
        $workflow = $service->createIntake($lead, $this->form());
        $workflow->forceFill(['status' => 'needs_information'])->save();

        $service->updateIntake($lead, $workflow->id, $this->form(['owner_name' => '', 'owner_phone' => '']));

        $workflow->refresh();
        $this->assertSame('Chủ nhà', $workflow->owner_name);
        $this->assertSame('0912345678', $workflow->owner_phone);
    }
}
