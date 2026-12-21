<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\SecurityCenter;
use App\Models\NovaDenyRule;
use App\Services\NovaAccessService;
use App\Services\NovaDenyRuleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class DenyRuleTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['nova_demo.enabled' => false]);
        $this->verifiedSession();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function rule(array $over = []): array
    {
        return $over + ['subject_type' => 'user', 'permission' => 'contact.view', 'days' => 0, 'reason' => 'Đang điều tra nghi lộ thông tin chủ nhà'];
    }

    public function test_a_deny_rule_beats_an_approved_grant_and_is_audited(): void
    {
        $admin = $this->staff('admin');
        $seller = $this->staff('ctv');
        $listing = $this->inventoryListing($this->staff('ctv'));
        $access = app(NovaAccessService::class);
        $request = $access->request($seller, $listing->id, 60, 'introduce_customer', 'Khách đang cần xem căn này gấp');
        $access->approve($admin, $request->id, 'ok');
        $this->assertSame('0912345678', $access->revealContact($seller, $listing->id)['phone']);

        app(NovaDenyRuleService::class)->create($admin, $this->rule(['user_id' => $seller->id]));

        try { $access->revealContact($seller, $listing->id); $this->fail('deny rule ignored'); } catch (AuthorizationException $e) { $this->assertStringContainsString('Admin chặn', $e->getMessage()); }
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.deny_rule_created', 'actor_user_id' => $admin->id]);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.contact_denied', 'actor_user_id' => $seller->id]);
    }

    public function test_a_role_rule_can_be_limited_to_one_product_and_stops_at_its_end_date(): void
    {
        $admin = $this->staff('admin');
        $expert = $this->staff('expert');
        $source = $this->staff('ctv');
        $hidden = $this->inventoryListing($source);
        $other = $this->inventoryListing($source);
        $service = app(NovaDenyRuleService::class);
        $service->create($admin, $this->rule(['subject_type' => 'role', 'role' => 'expert', 'listing_code' => $hidden->code, 'days' => 1]));

        $this->assertNotNull($service->match($expert, $hidden, 'contact.view'));
        $this->assertNull($service->match($expert, $other, 'contact.view'), 'rule is limited to one product');
        $this->assertNotNull($service->match($expert, $hidden, 'contact.view'));

        Carbon::setTestNow(now()->addDays(2));
        $this->assertNull($service->match($expert, $hidden, 'contact.view'), 'expired rule must stop applying');
    }

    public function test_admin_can_never_be_targeted_and_input_is_validated(): void
    {
        $admin = $this->staff('admin');
        $other = $this->staff('admin');
        $service = app(NovaDenyRuleService::class);

        foreach ([
            $this->rule(['user_id' => $other->id]),
            $this->rule(['subject_type' => 'role', 'role' => 'admin']),
            $this->rule(['user_id' => $this->staff('ctv')->id, 'reason' => 'ngắn']),
            $this->rule(['user_id' => $this->staff('ctv')->id, 'permission' => 'export.all']),
            $this->rule(['user_id' => $this->staff('ctv')->id, 'listing_code' => 'KHONG-CO']),
        ] as $bad) {
            try { $service->create($admin, $bad); $this->fail('invalid rule accepted'); } catch (ValidationException) { $this->assertTrue(true); }
        }
        $this->assertSame(0, NovaDenyRule::query()->count());
        $this->expectException(AuthorizationException::class);
        $service->create($this->staff('ctv'), $this->rule(['user_id' => $other->id]));
    }

    public function test_disabling_keeps_history_and_restores_access(): void
    {
        $admin = $this->staff('admin');
        $seller = $this->staff('ctv');
        $service = app(NovaDenyRuleService::class);
        $rule = $service->create($admin, $this->rule(['user_id' => $seller->id, 'permission' => '*']));
        $listing = $this->inventoryListing($this->staff('ctv'));
        $this->assertNotNull($service->match($seller, $listing, 'document.view'));

        $service->disable($admin, $rule->id, 'Điều tra xong, không có vi phạm');

        $this->assertNull($service->match($seller, $listing, 'document.view'));
        $this->assertDatabaseHas('nova_deny_rules', ['id' => $rule->id, 'disabled_by_user_id' => $admin->id]);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.deny_rule_disabled', 'subject_id' => $rule->id]);
        try { $service->disable($admin, $rule->id, 'Gỡ lần hai nữa'); $this->fail('double disable'); } catch (ValidationException) { $this->assertTrue(true); }
    }

    public function test_admin_screen_creates_and_disables_a_rule(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $this->actingAs($admin);

        $component = Livewire::test(SecurityCenter::class)->call('setTab', 'deny')
            ->set('denyType', 'user')->set('denyUserId', (string) $target->id)->set('denyPermission', 'contact.view')->set('denyDays', 7)->set('denyReason', 'Nghi ngờ thu thập thông tin hàng loạt')
            ->call('createDenyRule')->assertHasNoErrors();
        $rule = NovaDenyRule::query()->firstOrFail();
        $this->assertSame((int) $target->id, (int) $rule->subject_user_id);

        $component->call('startDisableRule', $rule->id)->set('note', 'Đã làm việc với nhân sự')->call('confirmDisableRule');
        $this->assertNotNull($rule->fresh()->disabled_at);

        $this->actingAs($this->staff('ctv'));
        Livewire::test(SecurityCenter::class)->assertForbidden();
    }
}
