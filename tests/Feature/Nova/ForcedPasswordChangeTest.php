<?php

namespace Tests\Feature\Nova;

use App\Http\Middleware\EnsureNovaStaffAccess;
use App\Livewire\Nova\ProfileDesk;
use App\Services\NovaStaffManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\BuildsNovaData;
use Tests\TestCase;

class ForcedPasswordChangeTest extends TestCase
{
    use BuildsNovaData, RefreshDatabase;

    private function flag(\App\Models\User $user): void
    {
        $user->novaStaffProfile->forceFill(['password_change_required_at' => now()])->save();
    }

    public function test_flagged_staff_can_only_reach_their_profile(): void
    {
        $user = $this->staff('ctv');
        $this->flag($user);

        foreach (['nova.home', 'nova.inventory', 'nova.listings', 'nova.tasks'] as $route) {
            $this->actingAs($user)->withSession($this->verifiedSessionData())->get(route($route))->assertRedirect(route('nova.profile'));
        }
        $this->actingAs($user)->withSession($this->verifiedSessionData())->get(route('nova.profile'))->assertOk()->assertSee('Bạn cần đổi mật khẩu trước khi dùng NOVA');
    }

    public function test_unflagged_staff_are_not_redirected(): void
    {
        $user = $this->staff('ctv');

        $this->actingAs($user)->withSession($this->verifiedSessionData())->get(route('nova.tasks'))->assertOk();
    }

    public function test_changing_the_password_clears_the_flag_and_is_audited(): void
    {
        $user = $this->staff('ctv', 'active', 'Mat-Khau-Tam-Cua-Admin-1');
        $this->flag($user);

        // Livewire::test posts to a synthetic /livewire-testing path, so the route-aware gate cannot see "nova.profile"; in a browser it can.
        $this->withoutMiddleware(EnsureNovaStaffAccess::class)->actingAs($user);
        $this->verifiedSession();
        Livewire::test(ProfileDesk::class)
            ->set('currentPassword', 'Mat-Khau-Tam-Cua-Admin-1')->set('newPassword', 'Mat-Khau-Rieng-Cua-Toi-2')->set('newPassword_confirmation', 'Mat-Khau-Rieng-Cua-Toi-2')
            ->call('changePassword')->assertHasNoErrors();

        $this->assertNull($user->fresh()->novaStaffProfile->password_change_required_at);
        $this->assertTrue(Hash::check('Mat-Khau-Rieng-Cua-Toi-2', $user->fresh()->password));
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'auth.password_changed', 'actor_user_id' => $user->id]);
    }

    public function test_the_same_password_is_rejected_and_the_flag_stays(): void
    {
        $user = $this->staff('ctv', 'active', 'Mat-Khau-Tam-Cua-Admin-1');
        $this->flag($user);

        // Livewire::test posts to a synthetic /livewire-testing path, so the route-aware gate cannot see "nova.profile"; in a browser it can.
        $this->withoutMiddleware(EnsureNovaStaffAccess::class)->actingAs($user);
        $this->verifiedSession();
        Livewire::test(ProfileDesk::class)
            ->set('currentPassword', 'Mat-Khau-Tam-Cua-Admin-1')->set('newPassword', 'Mat-Khau-Tam-Cua-Admin-1')->set('newPassword_confirmation', 'Mat-Khau-Tam-Cua-Admin-1')
            ->call('changePassword')->assertHasErrors('newPassword');

        $this->assertNotNull($user->fresh()->novaStaffProfile->password_change_required_at);
    }

    public function test_admin_can_require_a_change_once_and_not_for_themselves(): void
    {
        $admin = $this->staff('admin');
        $target = $this->staff('ctv');
        $this->verifiedSession();
        $service = app(NovaStaffManagementService::class);

        $service->requirePasswordChange($admin, $target->id, 'Nghi lộ mật khẩu qua nhóm chat');

        $this->assertNotNull($target->fresh()->novaStaffProfile->password_change_required_at);
        $this->assertDatabaseHas('nova_notifications', ['recipient_user_id' => $target->id, 'type' => 'security']);
        $this->assertDatabaseHas('nova_audit_logs', ['event' => 'staff.password_change_required', 'actor_user_id' => $admin->id]);
        foreach ([[$target->id, 'Lý do hợp lệ lần hai'], [$admin->id, 'Lý do hợp lệ cho chính mình']] as [$id, $why]) {
            try { $service->requirePasswordChange($admin, $id, $why); $this->fail("allowed for {$id}"); } catch (ValidationException) { $this->assertTrue(true); }
        }
    }
}
