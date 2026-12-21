<?php

namespace Tests\Feature\Nova;

use App\Services\NovaDemoRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class DemoRulesTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['nova_demo.enabled' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_everything_is_off_unless_the_flag_is_on(): void
    {
        config(['nova_demo.enabled' => false]);
        $ctv = $this->staff('ctv');
        $listing = $this->inventoryListing($ctv, 99);
        Carbon::setTestNow(Carbon::today()->setTime(23, 0));

        $this->assertNull(app(NovaDemoRules::class)->deny($ctv, $listing, 'contact.view'));
    }

    public function test_high_value_listing_is_closed_to_everyone_but_admin(): void
    {
        $rules = app(NovaDemoRules::class);
        $ctv = $this->staff('ctv');
        $admin = $this->staff('admin');

        $this->assertSame('D1-high-value', $rules->deny($ctv, $this->inventoryListing($ctv, 30), 'contact.request')['rule']);
        $this->assertSame('D1-high-value', $rules->deny($ctv, $this->inventoryListing($ctv, 30000, 'Triệu'), 'contact.view')['rule']);
        $this->assertNull($rules->deny($ctv, $this->inventoryListing($ctv, 29.9), 'contact.request'));
        $this->assertNull($rules->deny($admin, $this->inventoryListing($ctv, 45), 'contact.view'));
    }

    public function test_quiet_hours_block_viewing_but_not_requesting(): void
    {
        $rules = app(NovaDemoRules::class);
        $ctv = $this->staff('ctv');
        $admin = $this->staff('admin');
        $listing = $this->inventoryListing($ctv, 2);

        foreach ([[23, 0, true], [5, 59, true], [6, 0, false], [10, 0, false], [21, 59, false], [22, 0, true]] as [$h, $m, $denied]) {
            Carbon::setTestNow(Carbon::today()->setTime($h, $m));
            $this->assertSame($denied, $rules->deny($ctv, $listing, 'contact.view') !== null, "{$h}:{$m} contact.view");
            $this->assertSame($denied, $rules->deny($ctv, $listing, 'document.view') !== null, "{$h}:{$m} document.view");
            $this->assertNull($rules->deny($ctv, $listing, 'contact.request'), "{$h}:{$m} contact.request");
            $this->assertNull($rules->deny($admin, $listing, 'contact.view'), "{$h}:{$m} admin");
        }
    }

    public function test_commission_split_adds_up_to_the_whole_commission(): void
    {
        $rules = app(NovaDemoRules::class);
        $lines = $rules->split(10_900_000_000);

        $this->assertEqualsWithDelta(100.0, array_sum(array_column($lines, 'percent')), 0.001);
        $this->assertEquals($rules->commission(10_900_000_000), array_sum(array_column($lines, 'amount')));
        $this->assertSame(218_000_000.0, $rules->commission(10_900_000_000));
    }
}
