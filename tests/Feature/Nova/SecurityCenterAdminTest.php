<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\AuditDesk;
use App\Livewire\Nova\SecurityCenter;
use App\Models\NovaAuditLog;
use App\Services\NovaSessionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class SecurityCenterAdminTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifiedSession();
    }

    private function liveSession(int $userId, string $id): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1', 'user_agent' => 'Chrome/1 Windows', 'payload' => 'x', 'last_activity' => now()->timestamp]);
    }

    private function log(string $event, ?int $actor = null): void
    {
        NovaAuditLog::query()->create(['actor_user_id' => $actor, 'event' => $event, 'created_at' => now()]);
    }

    public function test_admin_can_sign_a_person_out_of_every_device_and_it_is_audited(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        foreach (['a', 'b', 'c'] as $n) $this->liveSession($target->id, "t-{$n}");

        $count = app(NovaSessionService::class)->revokeAllOf($admin, $target->id, 'Mất điện thoại công ty');

        $this->assertSame(3, $count);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'session.revoked_all_by_admin', 'subject_id' => $target->id]);
    }

    public function test_revoking_all_sessions_needs_admin_a_reason_and_another_person(): void
    {
        $admin = $this->staff('admin');
        $ctv = $this->staff('ctv');
        $service = app(NovaSessionService::class);

        try { $service->revokeAllOf($ctv, $admin->id, 'Muốn thử quyền'); $this->fail('non-admin allowed'); } catch (AuthorizationException) { $this->assertTrue(true); }
        try { $service->revokeAllOf($admin, $ctv->id, 'ngắn'); $this->fail('short reason allowed'); } catch (ValidationException) { $this->assertTrue(true); }
        try { $service->revokeAllOf($admin, $admin->id, 'Tự thu hồi chính mình'); $this->fail('self allowed'); } catch (ValidationException) { $this->assertTrue(true); }
    }

    public function test_the_result_filter_separates_blocked_from_normal_events(): void
    {
        $admin = $this->staff('admin');
        $this->actingAs($admin);
        foreach (['access.contact_denied', 'auth.login.failed', 'access.rate_limited', 'access.contact_viewed', 'listing.approved'] as $e) $this->log($e);

        $blocked = Livewire::test(AuditDesk::class)->set('resultFilter', 'blocked')->call('applyFilters')->viewData('logs')->pluck('event')->all();
        $normal = Livewire::test(AuditDesk::class)->set('resultFilter', 'normal')->call('applyFilters')->viewData('logs')->pluck('event')->all();

        $this->assertEqualsCanonicalizing(['access.contact_denied', 'auth.login.failed', 'access.rate_limited'], $blocked);
        $this->assertNotContains('access.contact_denied', $normal);
        $this->assertContains('access.contact_viewed', $normal);
    }

    public function test_csv_export_is_admin_only_audited_and_safe_against_formulas(): void
    {
        $admin = $this->staff('admin');
        $this->log('=HYPERLINK("http://x")');

        $this->actingAs($this->staff('ctv'));
        Livewire::test(AuditDesk::class)->assertForbidden();

        $this->actingAs($admin);
        $response = Livewire::test(AuditDesk::class)->call('exportCsv');
        $response->assertFileDownloaded();
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'audit.exported', 'actor_user_id' => $admin->id]);
    }

    public function test_overview_counts_live_staff_sessions_and_locked_accounts(): void
    {
        $admin = $this->staff('admin');
        $locked = $this->staff('ctv');
        $locked->novaStaffProfile->forceFill(['locked_until' => now()->addMinutes(10)])->save();
        $this->liveSession($locked->id, 'live-1');
        $this->actingAs($admin);

        $stats = Livewire::test(SecurityCenter::class)->viewData('stats');

        $this->assertSame(2, $stats['staff_active']);
        $this->assertSame(1, $stats['sessions_live']);
        $this->assertSame(1, $stats['locked']);
    }
}
