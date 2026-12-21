<?php

namespace Tests\Feature\Nova;

use App\Livewire\Nova\Auth\Login;
use App\Models\NovaAuditLog;
use App\Models\NovaNotification;
use App\Models\NovaPasswordResetRequest;
use App\Services\NovaStaffManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private function service(): NovaStaffManagementService
    {
        return app(NovaStaffManagementService::class);
    }

    public function test_admin_reset_returns_a_one_time_password_and_locks_everything_down(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $this->verifiedSession();
        DB::table('sessions')->insert(['id' => 'sess-a', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('sessions')->insert(['id' => 'sess-b', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        $request = NovaPasswordResetRequest::query()->create(['staff_user_id' => $target->id]);

        $temporary = $this->service()->resetPasswordByAdmin($admin, $target->id, 'Gọi số đã lưu, đúng người');

        $this->assertMatchesRegularExpression('/^[a-km-zA-HJ-NP-Z2-9]{4}(-[a-km-zA-HJ-NP-Z2-9]{4}){3}$/', $temporary);
        $this->assertTrue(Hash::check($temporary, $target->fresh()->password));
        $this->assertNotNull($target->fresh()->novaStaffProfile->password_change_required_at);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $target->id)->count());
        $this->assertSame('done', $request->fresh()->status);
        $this->assertSame($admin->id, (int) $request->fresh()->handled_by_user_id);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'staff.password_reset.admin', 'actor_user_id' => $admin->id, 'reason' => 'Gọi số đã lưu, đúng người']);
        $this->assertSame(0, NovaAuditLog::query()->where('new_values', 'like', '%' . $temporary . '%')->orWhere('reason', 'like', '%' . $temporary . '%')->count(), 'the password must never reach the audit log');
    }

    public function test_reset_is_refused_for_non_admins_self_ended_staff_and_missing_notes(): void
    {
        $admin = $this->staff('admin');
        $ctv = $this->staff('ctv');
        $ended = $this->staff('ctv', 'ended');
        $this->verifiedSession();

        try { $this->service()->resetPasswordByAdmin($ctv, $admin->id, 'Gọi số đã lưu, đúng người'); $this->fail('non-admin allowed'); } catch (AuthorizationException) { $this->assertTrue(true); }
        foreach ([[$admin->id, 'Gọi số đã lưu, đúng người'], [$ended->id, 'Gọi số đã lưu, đúng người'], [$ctv->id, 'abc'], [$ctv->id, '']] as [$id, $note]) {
            try { $this->service()->resetPasswordByAdmin($admin, $id, $note); $this->fail("allowed for {$id} / '{$note}'"); } catch (ValidationException) { $this->assertTrue(true); }
        }
        $this->assertDatabaseMissing('nova_audit_logs', ['event' => 'staff.password_reset.admin']);
    }

    public function test_dismissing_a_request_needs_a_reason_and_closes_it(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $this->verifiedSession();
        $request = NovaPasswordResetRequest::query()->create(['staff_user_id' => $target->id]);

        $this->expectException(ValidationException::class);
        try { $this->service()->dismissResetRequest($admin, $request->id, 'x'); } finally {
            $this->assertSame('pending', $request->fresh()->status);
        }
    }

    public function test_dismiss_marks_the_request_and_audits_it(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $this->verifiedSession();
        $request = NovaPasswordResetRequest::query()->create(['staff_user_id' => $target->id]);

        $this->service()->dismissResetRequest($admin, $request->id, 'Không xác minh được người gọi');

        $this->assertSame('dismissed', $request->fresh()->status);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'staff.password_reset_request.dismissed', 'actor_user_id' => $admin->id]);
    }

    public function test_forgot_password_answers_every_code_the_same_and_only_records_real_ones(): void
    {
        $adminA = $this->staff('admin');
        $adminB = $this->staff('admin');
        $target = $this->staff('ctv');
        $suspended = $this->staff('ctv', 'suspended');

        $unknown = Livewire::test(Login::class)->set('resetCode', 'KHONG-TON-TAI')->call('requestReset')->assertSet('resetSent', true);
        Livewire::test(Login::class)->set('resetCode', $suspended->novaStaffProfile->staff_code)->call('requestReset')->assertSet('resetSent', true);
        $this->assertSame(0, NovaPasswordResetRequest::query()->count(), 'unknown and inactive codes must create nothing');

        Livewire::test(Login::class)->set('resetCode', $target->novaStaffProfile->staff_code)->call('requestReset')->assertSet('resetSent', true);
        $this->assertSame(1, NovaPasswordResetRequest::query()->where('staff_user_id', $target->id)->count());
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'auth.password_reset_requested', 'actor_user_id' => $target->id]);
        $this->assertSame(2, NovaNotification::query()->where('type', 'security')->where('title', 'Yêu cầu đặt lại mật khẩu')->whereIn('recipient_user_id', [$adminA->id, $adminB->id])->count());

        Livewire::test(Login::class)->set('resetCode', $target->novaStaffProfile->staff_code)->call('requestReset');
        $this->assertSame(1, NovaPasswordResetRequest::query()->where('staff_user_id', $target->id)->count(), 'no duplicate while one is pending');
    }

    public function test_forgot_password_is_rate_limited_per_code(): void
    {
        $target = $this->staff('ctv');
        $code = $target->novaStaffProfile->staff_code;
        foreach ([1, 2, 3] as $_) {
            Livewire::test(Login::class)->set('resetCode', $code)->call('requestReset')->assertHasNoErrors();
        }
        Livewire::test(Login::class)->set('resetCode', $code)->call('requestReset')->assertHasErrors('resetCode');
    }
}
