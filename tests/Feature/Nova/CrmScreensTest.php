<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\CustomerDesk;
use App\Livewire\Nova\MatchingDesk;
use App\Livewire\Nova\TaskDesk;
use App\Models\Customer;
use App\Models\NovaCustomerListingMatch;
use App\Models\NovaCustomerNeed;
use App\Models\NovaTask;
use App\Models\NovaValuation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class CrmScreensTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private static int $seq = 5000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    private function need(int $assignee, string $status = 'new', string $name = 'Khách thử', string $type = 'Nhà phố'): NovaCustomerNeed
    {
        $c = new Customer();
        $c->forceFill(['code' => 'KH' . (++self::$seq), 'name' => $name, 'phone' => '09' . str_pad((string) self::$seq, 8, '0', STR_PAD_LEFT), 'assigned_user_id' => $assignee])->save();
        $n = new NovaCustomerNeed();
        $n->forceFill(['customer_id' => $c->id, 'transaction_type' => 'sale', 'lifecycle_status' => $status, 'property_type' => $type, 'budget_from' => 2_000_000_000, 'budget_to' => 3_000_000_000, 'is_active' => true])->save();

        return $n;
    }

    public function test_the_needs_list_filters_by_status_with_counts_and_searches_name_or_code(): void
    {
        $ctv = $this->staff('ctv');
        $this->need($ctv->id, 'new', 'An');
        $this->need($ctv->id, 'consulting', 'Bình');
        $matched = $this->need($ctv->id, 'matched', 'Chi');
        $this->need($this->staff('ctv')->id, 'new', 'Người khác');
        $this->actingAs($ctv);

        $c = Livewire::test(CustomerDesk::class);
        $this->assertSame(['all' => 3, 'done' => 1, 'open' => 2], $c->viewData('needCounts'));

        $open = Livewire::test(CustomerDesk::class)->call('setNeedFilter', 'open');
        $this->assertCount(2, $open->viewData('needs'));
        $done = Livewire::test(CustomerDesk::class)->call('setNeedFilter', 'done');
        $this->assertSame($matched->id, $done->viewData('needs')->first()->id);
        $found = Livewire::test(CustomerDesk::class)->set('needSearch', $matched->customer->code);
        $this->assertCount(1, $found->viewData('needs'));
        $this->assertCount(0, Livewire::test(CustomerDesk::class)->set('needSearch', 'Người khác')->viewData('needs'), 'search never leaves the user scope');
        Livewire::test(CustomerDesk::class)->call('setNeedFilter', 'bogus')->assertStatus(422);
    }

    public function test_task_chips_count_open_and_completed_and_a_customer_link_prefills_the_form(): void
    {
        $ctv = $this->staff('ctv');
        $need = $this->need($ctv->id);
        $mk = fn (string $status) => (new NovaTask())->forceFill(['title' => 'Việc ' . $status, 'status' => $status, 'assignee_user_id' => $ctv->id, 'created_by_user_id' => $ctv->id])->save();
        $mk('open'); $mk('in_progress'); $mk('completed');
        $this->actingAs($ctv);

        $counts = Livewire::test(TaskDesk::class)->viewData('taskCounts');
        $this->assertSame(['all' => 3, 'completed' => 1, 'active' => 2], $counts);

        $this->get(route('nova.tasks', ['customer' => $need->customer_id, 'need' => $need->id]), []);
        $prefilled = Livewire::withQueryParams(['customer' => $need->customer_id, 'need' => $need->id])->test(TaskDesk::class);
        $prefilled->assertSet('customerId', $need->customer_id)->assertSet('needId', $need->id)->assertSet('showForm', true);

        $other = $this->need($this->staff('ctv')->id);
        Livewire::withQueryParams(['customer' => $other->customer_id])->test(TaskDesk::class)->assertSet('customerId', null);
    }

    public function test_matching_desk_filters_by_type_and_shows_the_fit_panel_with_budget_left(): void
    {
        $ctv = $this->staff('ctv');
        $need = $this->need($ctv->id, 'new', 'Khách A', 'Nhà phố');
        $this->need($ctv->id, 'new', 'Khách B', 'Đất nền');
        $listing = $this->inventoryListing($this->staff('expert'), 2, 'Tỷ');
        (new NovaCustomerListingMatch())->forceFill([
            'customer_id' => $need->customer_id, 'customer_need_id' => $need->id, 'listing_id' => $listing->id, 'score' => 83, 'status' => 'confirmed',
            'criteria' => [['label' => 'Trong ngân sách', 'applicable' => true, 'matched' => true], ['label' => 'Diện tích phù hợp', 'applicable' => false, 'matched' => false]],
        ])->save();
        NovaValuation::query()->where('listing_id', $listing->id)->update(['amount' => 2_400_000_000]);
        $this->actingAs($ctv);

        $types = Livewire::test(MatchingDesk::class)->set('typeFilter', 'Đất nền')->viewData('needs');
        $this->assertSame(['Đất nền'], $types->pluck('property_type')->all());

        Livewire::test(MatchingDesk::class)->call('showMatches', $need->id)
            ->assertSee('Phù hợp sơ bộ')->assertSee('600.000.000')->assertSee('Sao chép tin nhắn')
            ->assertDontSee('0912345678'); // owner phone never appears in the copy-only message
    }

    public function test_the_customer_profile_shows_staff_created_date_and_introduced_products(): void
    {
        $ctv = $this->staff('ctv');
        $need = $this->need($ctv->id);
        $listing = $this->inventoryListing($this->staff('expert'));
        (new NovaCustomerListingMatch())->forceFill(['customer_id' => $need->customer_id, 'customer_need_id' => $need->id, 'listing_id' => $listing->id, 'score' => 70, 'status' => 'introduced', 'criteria' => []])->save();
        $this->actingAs($ctv);

        Livewire::test(CustomerDesk::class)->call('openProfile', $need->id)
            ->assertSee('Phụ trách: ' . $ctv->name)->assertSee('Sản phẩm đã giới thiệu')->assertSee($listing->code)->assertSee('Nhắc chăm sóc');
    }

    public function test_the_seven_day_care_plan_creates_seven_tasks_once_and_respects_scope(): void
    {
        $ctv = $this->staff('ctv');
        $need = $this->need($ctv->id);
        $foreign = $this->need($this->staff('ctv')->id);
        $this->actingAs($ctv);

        Livewire::test(CustomerDesk::class)->call('createCarePlan', $need->id)->assertSet('successMessage', 'Đã tạo 7 việc chăm sóc cho 7 ngày tới trong mục Công việc.');
        $this->assertSame(7, NovaTask::query()->where('customer_need_id', $need->id)->where('assignee_user_id', $ctv->id)->count());
        $this->assertSame(7, NovaTask::query()->where('customer_need_id', $need->id)->distinct()->count('due_at'));

        Livewire::test(CustomerDesk::class)->call('createCarePlan', $need->id);
        $this->assertSame(7, NovaTask::query()->where('customer_need_id', $need->id)->count(), 'a running plan is never duplicated');

        try {
            Livewire::test(CustomerDesk::class)->call('createCarePlan', $foreign->id);
            $this->fail('another person\'s customer must not be reachable');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertSame(0, NovaTask::query()->where('customer_need_id', $foreign->id)->count());
    }
}
