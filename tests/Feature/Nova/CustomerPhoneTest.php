<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\CustomerDesk;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class CustomerPhoneTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private static int $seq = 1000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    private function customer(int $assignee): Customer
    {
        $c = new Customer();
        $c->forceFill(['code' => 'KH' . (++self::$seq), 'name' => 'Khách thử', 'phone' => '0987654321', 'assigned_user_id' => $assignee])->save();

        return $c;
    }

    public function test_the_assignee_can_show_the_phone_and_every_show_is_audited(): void
    {
        $ctv = $this->staff('ctv');
        $customer = $this->customer($ctv->id);
        $this->actingAs($ctv);

        Livewire::test(CustomerDesk::class)->call('revealPhone', $customer->id)->assertSet('revealedPhones', [$customer->id]);

        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'crm.customer_phone_viewed', 'actor_user_id' => $ctv->id, 'subject_id' => $customer->id]);
    }

    public function test_someone_outside_the_customers_scope_cannot_show_it(): void
    {
        $customer = $this->customer($this->staff('ctv')->id);
        $this->actingAs($this->staff('ctv'));

        Livewire::test(CustomerDesk::class)->call('revealPhone', $customer->id)->assertForbidden();
        $this->assertDatabaseMissing('nova_audit_logs', ['event' => 'crm.customer_phone_viewed']);
    }

    public function test_showing_phones_too_fast_is_stopped_and_audited(): void
    {
        $ctv = $this->staff('ctv');
        $this->actingAs($ctv);
        $component = Livewire::test(CustomerDesk::class);
        for ($i = 0; $i < 30; $i++) $component->call('revealPhone', $this->customer($ctv->id)->id);

        $component->call('revealPhone', $this->customer($ctv->id)->id)->assertStatus(429);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'crm.customer_phone_rate_limited', 'actor_user_id' => $ctv->id]);
    }
}
