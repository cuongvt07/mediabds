<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\Home;
use App\Models\NovaListingWorkflow;
use App\Services\NovaListingWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class DashboardDeltaTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    private function form(string $t): array
    {
        return [
            'title' => $t, 'transaction_type' => 'ban', 'property_type' => 'Nhà phố', 'province_name' => 'Hà Nội', 'district_name' => 'Cầu Giấy', 'ward_name' => 'Dịch Vọng',
            'land_area' => 50, 'front_width' => 4, 'road_width' => 6, 'floors' => 3, 'bedrooms' => 3, 'toilets' => 2, 'asking_price' => 5, 'price_unit' => 'Tỷ',
            'description' => 'Mô tả', 'video_link' => '', 'precise_address' => 'Số 1 ngõ ' . $t, 'land_type' => '', 'construction_area' => '', 'usable_area' => '',
            'legal_status' => 'Sổ đỏ', 'legal_notes' => '', 'owner_name' => 'Chủ nhà', 'owner_phone' => '0912345678', 'source_user_id' => null, 'owner_user_id' => null,
        ];
    }

    public function test_submitted_card_compares_with_the_previous_period_and_year_range_is_accepted(): void
    {
        $ctv = $this->staff('ctv');
        $service = app(NovaListingWorkflowService::class);
        $service->createIntake($ctv, $this->form('Mới 1'));
        $service->createIntake($ctv, $this->form('Mới 2'));
        $old = $service->createIntake($ctv, $this->form('Cũ'));
        NovaListingWorkflow::query()->whereKey($old->id)->update(['submitted_at' => now()->subDays(10)]);
        $this->actingAs($ctv);

        $c = Livewire::test(Home::class);
        $card = collect($c->viewData('cards'))->firstWhere(0, 'Nguồn đã nộp');
        $this->assertSame(2, $card[1]);
        $this->assertSame(1, $card[5], '2 this week minus 1 in the week before');
        $this->assertNull(collect($c->viewData('cards'))->firstWhere(0, 'Khách hàng')[5]);
        $c->assertSee('so với kỳ trước');

        $year = Livewire::test(Home::class)->set('period', '365');
        $this->assertCount(12, $year->viewData('chart'));
        $this->assertSame(3, collect($year->viewData('cards'))->firstWhere(0, 'Nguồn đã nộp')[1]);
    }
}
