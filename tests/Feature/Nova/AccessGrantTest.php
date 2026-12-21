<?php

namespace Tests\Feature\Nova;

use App\Console\Commands\NovaExpireAccessGrants;
use App\Livewire\Nova\Auth\Login;
use App\Models\NovaAuditLog;
use App\Models\NovaStaffProfile;
use App\Services\NovaAccessService;
use App\Services\NovaStaffManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class AccessGrantTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private NovaAccessService $access;

    protected function setUp(): void
    {
        parent::setUp();
        config(['nova_demo.enabled' => false]);
        $this->access = app(NovaAccessService::class);
        $this->verifiedSession();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function approvedGrant(): array
    {
        $source = $this->staff('ctv');
        $seller = $this->staff('ctv');
        $admin = $this->staff('admin');
        $listing = $this->inventoryListing($source);
        $request = $this->access->request($seller, $listing->id, 60, 'introduce_customer', 'Khách đang cần xem căn này gấp');
        $this->access->approve($admin, $request->id, 'Đồng ý');

        return [$seller, $admin, $listing, $request->fresh()];
    }

    public function test_without_a_grant_the_contact_stays_hidden_and_the_attempt_is_audited(): void
    {
        $listing = $this->inventoryListing($this->staff('ctv'));
        $stranger = $this->staff('ctv');

        $this->expectException(AuthorizationException::class);
        try {
            $this->access->revealContact($stranger, $listing->id);
        } finally {
            $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.contact_denied', 'actor_user_id' => $stranger->id, 'subject_id' => $listing->id]);
        }
    }

    public function test_the_source_and_admin_see_the_contact_directly(): void
    {
        $source = $this->staff('ctv');
        $listing = $this->inventoryListing($source);

        $this->assertSame('0912345678', $this->access->revealContact($source, $listing->id)['phone']);
        $this->assertSame('0912345678', $this->access->revealContact($this->staff('admin'), $listing->id)['phone']);
    }

    public function test_a_requester_cannot_approve_or_reject_their_own_request(): void
    {
        $seller = $this->staff('ctv');
        $listing = $this->inventoryListing($this->staff('ctv'));
        $request = $this->access->request($seller, $listing->id, 60, 'verify_information', 'Cần xác minh thông tin pháp lý');

        foreach (['approve' => [$seller, $request->id, 'ok'], 'reject' => [$seller, $request->id, 'Không đồng ý']] as $method => $args) {
            try { $this->access->{$method}(...$args); $this->fail("{$method} allowed"); } catch (AuthorizationException) { $this->assertTrue(true); }
        }
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_a_double_submit_is_refused_while_one_request_is_open(): void
    {
        $seller = $this->staff('ctv');
        $listing = $this->inventoryListing($this->staff('ctv'));
        $this->access->request($seller, $listing->id, 60, 'verify_information', 'Cần xác minh thông tin pháp lý');

        $this->expectException(ValidationException::class);
        $this->access->request($seller, $listing->id, 60, 'verify_information', 'Cần xác minh thông tin pháp lý');
    }

    public function test_an_approved_grant_works_until_it_expires(): void
    {
        [$seller, , $listing] = $this->approvedGrant();

        $this->assertSame('0912345678', $this->access->revealContact($seller, $listing->id)['phone']);

        Carbon::setTestNow(now()->addMinutes(61));
        $this->expectException(AuthorizationException::class);
        $this->access->revealContact($seller, $listing->id);
    }

    public function test_revoking_a_grant_blocks_the_very_next_reveal(): void
    {
        [$seller, $admin, $listing, $request] = $this->approvedGrant();
        $this->access->revealContact($seller, $listing->id);

        $this->access->revoke($admin, $request->id, 'Nghi ngờ lộ thông tin');

        $this->assertNotNull($request->fresh()->revoked_at);
        $this->expectException(AuthorizationException::class);
        $this->access->revealContact($seller, $listing->id);
    }

    public function test_a_grant_for_one_listing_does_not_open_another(): void
    {
        [$seller, , , ] = $this->approvedGrant();
        $other = $this->inventoryListing($this->staff('ctv'));

        $this->expectException(AuthorizationException::class);
        $this->access->revealContact($seller, $other->id);
    }

    public function test_pulling_protected_data_too_fast_is_blocked_and_audited(): void
    {
        $source = $this->staff('ctv');
        $listing = $this->inventoryListing($source);
        RateLimiter::clear('nova-sensitive:' . $source->id);

        for ($i = 0; $i < NovaAccessService::SENSITIVE_PER_MINUTE; $i++) $this->access->revealContact($source, $listing->id);

        try { $this->access->revealContact($source, $listing->id); $this->fail('not throttled'); } catch (AuthorizationException) { $this->assertTrue(true); }
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'access.rate_limited', 'actor_user_id' => $source->id]);
    }

    public function test_expiry_is_recorded_once_and_the_requester_is_told(): void
    {
        [$seller, , $listing, $request] = $this->approvedGrant();
        $this->artisan('nova:expire-access-grants')->assertSuccessful();
        $this->assertDatabaseMissing('nova_audit_logs', ['event' => 'access.expired']);

        Carbon::setTestNow(now()->addMinutes(61));
        $this->artisan('nova:expire-access-grants')->assertSuccessful();
        $this->artisan('nova:expire-access-grants')->assertSuccessful();

        $this->assertSame(1, NovaAuditLog::query()->where('event', 'access.expired')->where('subject_id', $listing->id)->count());
        $this->assertDatabaseHas('nova_notifications', ['recipient_user_id' => $seller->id, 'dedupe_key' => 'access-expired:' . $request->id]);
    }

    public function test_the_audit_trail_cannot_be_edited_or_deleted(): void
    {
        $log = NovaAuditLog::query()->create(['event' => 'test.event', 'created_at' => now()]);

        foreach ([fn () => $log->update(['event' => 'x']), fn () => $log->delete()] as $change) {
            try { $change(); $this->fail('audit row changed'); } catch (\LogicException) { $this->assertTrue(true); }
        }
        $this->assertDatabaseHas('nova_audit_logs', ['id' => $log->id, 'event' => 'test.event']);
    }

    public function test_an_account_locks_after_repeated_wrong_passwords_even_from_other_addresses(): void
    {
        $user = $this->staff('ctv', 'active', 'Mat-Khau-Rieng-Cua-Toi-2');
        $profile = $user->novaStaffProfile;
        $profile->forceFill(['failed_login_count' => 9])->save();
        $key = 'nova-login:' . strtolower($profile->staff_code) . '|127.0.0.1';

        RateLimiter::clear($key);
        Livewire::test(Login::class)->set('staffCode', $profile->staff_code)->set('password', 'sai-mat-khau-1')->call('login');
        $this->assertNotNull($profile->fresh()->locked_until);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'auth.login.account_locked', 'actor_user_id' => $user->id]);

        RateLimiter::clear($key);
        Livewire::test(Login::class)->set('staffCode', $profile->staff_code)->set('password', 'Mat-Khau-Rieng-Cua-Toi-2')->call('login')->assertHasErrors('credentials');
        $this->assertGuest();

        Carbon::setTestNow(now()->addMinutes(16));
        RateLimiter::clear($key);
        Livewire::test(Login::class)->set('staffCode', $profile->staff_code)->set('password', 'Mat-Khau-Rieng-Cua-Toi-2')->call('login')->assertHasNoErrors();
        $this->assertSame(0, (int) $profile->fresh()->failed_login_count);
        $this->assertNull($profile->fresh()->locked_until);
    }

    public function test_suspending_a_person_signs_them_out_everywhere(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $recipient = $this->staff('ctv');
        DB::table('sessions')->insert(['id' => 'sess-' . $target->id, 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'x', 'last_activity' => now()->timestamp]);

        app(NovaStaffManagementService::class)->handoverAndChangeStatus($admin, $target->id, $recipient->id, 'suspended', 'Nghỉ việc tạm thời theo yêu cầu');

        $this->assertSame('suspended', NovaStaffProfile::query()->where('user_id', $target->id)->value('status'));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
    }

    public function test_an_issued_staff_code_cannot_be_changed(): void
    {
        $profile = $this->staff('ctv')->novaStaffProfile;

        $this->expectException(\LogicException::class);
        $profile->forceFill(['staff_code' => 'DA-DOI-MA'])->save();
    }
}
