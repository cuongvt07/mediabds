<?php

namespace App\Livewire\Nova\Auth;

use App\Models\NovaAuditLog;
use App\Models\NovaNotification;
use App\Models\NovaPasswordResetRequest;
use App\Models\NovaStaffProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    /** Wrong passwords on one account before it is locked for a while, whatever address they come from. */
    private const LOCK_AFTER = 10;
    private const LOCK_MINUTES = 15;

    public string $staffCode = '';

    public string $password = '';

    public bool $resetOpen = false;

    public string $resetCode = '';

    public bool $resetSent = false;

    public function mount()
    {
        if (auth()->check() && auth()->user()->hasActiveNovaProfile() && auth()->user()->hasVerifiedNovaSession()) {
            return redirect()->route('nova.home');
        }
    }

    public function login()
    {
        $this->validate([
            'staffCode' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'staffCode.required' => 'Vui lòng nhập mã nhân viên.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $key = 'nova-login:' . Str::lower(trim($this->staffCode)) . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            // One lockout record per window, so an attacker cannot flood the audit table.
            if (Cache::add($key . ':lock-logged', 1, 60)) $this->auditFailure('auth.login.locked', null);
            $this->addError('credentials', 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng chờ rồi thử lại.');
            return;
        }

        RateLimiter::hit($key, 60);

        $profile = NovaStaffProfile::query()
            ->with('user')
            ->where('staff_code', trim($this->staffCode))
            ->first();

        $user = $profile && $profile->status === 'active' ? $profile->user : null;

        // Persistent lockout per account (the IP throttle above resets when the attacker changes address).
        if ($user && $profile->locked_until?->isFuture()) {
            if (Cache::add('nova-account-lock-logged:' . $profile->id, 1, 300)) $this->auditFailure('auth.login.account_locked', $user->id);
            $this->addError('credentials', 'Tài khoản tạm khóa do nhập sai nhiều lần. Vui lòng thử lại sau ít phút hoặc liên hệ quản trị viên.');
            $this->reset('password');
            return;
        }

        $validPassword = $user && Hash::check($this->password, $user->password);
        $isPlaceholderPassword = $user && Hash::check('password', $user->password);

        if (! $user || ! $validPassword || $isPlaceholderPassword) {
            if ($user) {
                $failures = (int) $profile->failed_login_count + 1;
                $locks = $failures >= self::LOCK_AFTER;
                $profile->forceFill(['failed_login_count' => $locks ? 0 : $failures, 'locked_until' => $locks ? now()->addMinutes(self::LOCK_MINUTES) : null])->save();
                if ($locks) NovaAuditLog::query()->create([
                    'actor_user_id' => $user->id, 'event' => 'auth.login.account_locked', 'subject_type' => NovaStaffProfile::class, 'subject_id' => $profile->id,
                    'new_values' => ['staff_code' => $profile->staff_code, 'minutes' => self::LOCK_MINUTES], 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(), 'created_at' => now(),
                ]);
            }
            $this->auditFailure('auth.login.failed', $user?->id);
            $this->addError('credentials', 'Thông tin đăng nhập không hợp lệ hoặc tài khoản chưa được kích hoạt đầy đủ.');
            $this->reset('password');
            return;
        }

        RateLimiter::clear($key);
        if ($profile->failed_login_count || $profile->locked_until) $profile->forceFill(['failed_login_count' => 0, 'locked_until' => null])->save();
        Auth::login($user, false);
        request()->session()->regenerate();
        request()->session()->put([
            'nova.auth_verified' => true,
            'nova.auth_verified_at' => now()->timestamp,
        ]);

        NovaAuditLog::query()->create([
            'actor_user_id' => $user->id,
            'event' => 'auth.login.succeeded',
            'subject_type' => NovaStaffProfile::class,
            'subject_id' => $profile->id,
            'new_values' => ['staff_code' => $profile->staff_code],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->intended(route('nova.home'));
    }

    public function toggleReset(): void
    {
        $this->resetOpen = ! $this->resetOpen;
        $this->resetSent = false;
        $this->resetErrorBag();
    }

    /**
     * Forgot password: asks Admin to reset it. The answer is identical for every code, so the form cannot be used to
     * find out which staff codes exist; Admin verifies the person out of band before setting anything.
     */
    public function requestReset(): void
    {
        $this->validate(['resetCode' => ['required', 'string', 'max:64']], ['resetCode.required' => 'Vui lòng nhập mã nhân viên.']);
        $code = trim($this->resetCode);

        $ipKey = 'nova-reset-ip:' . request()->ip();
        $codeKey = 'nova-reset-code:' . Str::lower($code);
        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($codeKey, 3)) {
            $this->addError('resetCode', 'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau hoặc gọi trực tiếp cho quản trị viên.');
            return;
        }
        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($codeKey, 3600);

        $profile = NovaStaffProfile::query()->with('user')->where('staff_code', $code)->first();
        if ($profile && $profile->user && $profile->status === 'active'
            && ! NovaPasswordResetRequest::query()->where('staff_user_id', $profile->user_id)->where('status', 'pending')->exists()) {
            $request = NovaPasswordResetRequest::query()->create(['staff_user_id' => $profile->user_id, 'requested_ip' => request()->ip()]);
            NovaAuditLog::query()->create([
                'actor_user_id' => $profile->user_id, 'event' => 'auth.password_reset_requested', 'subject_type' => NovaPasswordResetRequest::class, 'subject_id' => $request->id,
                'new_values' => ['staff_code' => $profile->staff_code], 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(), 'created_at' => now(),
            ]);
            NovaStaffProfile::query()->where('nova_role', 'admin')->where('status', 'active')->pluck('user_id')->each(fn ($adminId) => NovaNotification::query()->create([
                'recipient_user_id' => $adminId, 'task_id' => null, 'type' => 'security', 'title' => 'Yêu cầu đặt lại mật khẩu',
                'body' => "{$profile->user->name} ({$profile->staff_code}) xin đặt lại mật khẩu. Hãy gọi xác minh danh tính rồi xử lý ở Trung tâm bảo mật → Yêu cầu mật khẩu.",
                'dedupe_key' => 'pwreset:' . $request->id . ':' . $adminId,
            ]));
        }

        $this->resetSent = true;
        $this->resetCode = '';
    }

    /**
     * Records who tried. The typed code is stored only when it is a real staff code; anything else (including a password
     * pasted into the wrong box) is reduced to a short keyed hash that still groups repeated attempts but cannot be read back.
     */
    private function auditFailure(string $event, ?int $userId): void
    {
        $typed = trim($this->staffCode);
        $known = $typed !== '' && NovaStaffProfile::query()->where('staff_code', $typed)->exists();
        NovaAuditLog::query()->create([
            'actor_user_id' => $userId,
            'event' => $event,
            'new_values' => ['staff_code' => $known ? $typed : 'không rõ #' . substr(hash_hmac('sha256', Str::lower($typed), (string) config('app.key')), 0, 8), 'known_code' => $known],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    public function render()
    {
        return view('livewire.nova.auth.login')->layout('components.layouts.nova-guest');
    }
}
