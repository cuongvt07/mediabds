<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\ListingIntake;
use App\Services\NovaListingWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class IntakeStatusFilterTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    private function form(string $title): array
    {
        return [
            'title' => $title, 'transaction_type' => 'ban', 'property_type' => 'Nhà phố', 'province_name' => 'Hà Nội', 'district_name' => 'Cầu Giấy', 'ward_name' => 'Dịch Vọng',
            'land_area' => 50, 'front_width' => 4, 'road_width' => 6, 'floors' => 3, 'bedrooms' => 3, 'toilets' => 2, 'asking_price' => 5, 'price_unit' => 'Tỷ',
            'description' => 'Mô tả', 'video_link' => '', 'precise_address' => 'Số 1 ngõ ' . $title, 'land_type' => '', 'construction_area' => '', 'usable_area' => '',
            'legal_status' => 'Sổ đỏ', 'legal_notes' => '', 'owner_name' => 'Chủ nhà', 'owner_phone' => '0912345678', 'source_user_id' => null, 'owner_user_id' => null,
        ];
    }

    public function test_status_chips_count_per_status_and_filter_the_list(): void
    {
        $ctv = $this->staff('ctv');
        $service = app(NovaListingWorkflowService::class);
        $a = $service->createIntake($ctv, $this->form('Alpha'));
        $service->createIntake($ctv, $this->form('Beta'));
        $a->forceFill(['status' => 'needs_information'])->save();
        $this->actingAs($ctv);

        $c = Livewire::test(ListingIntake::class);
        $counts = $c->viewData('statusCounts');
        $this->assertSame(1, (int) ($counts['needs_information'] ?? 0));
        $this->assertSame(2, (int) $counts->sum());

        $filtered = Livewire::test(ListingIntake::class)->call('setStatusFilter', 'needs_information');
        $this->assertCount(1, $filtered->viewData('workflows'));
        Livewire::test(ListingIntake::class)->call('setStatusFilter', 'bogus')->assertStatus(422);
    }
}
