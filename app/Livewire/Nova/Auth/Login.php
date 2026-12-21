<?php

namespace App\Livewire\Nova\Auth;

use App\Models\NovaAuditLog;
use App\Models\NovaStaffProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    public string $staffCode = '';

    public string $password = '';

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
        $validPassword = $user && Hash::check($this->password, $user->password);
        $isPlaceholderPassword = $user && Hash::check('password', $user->password);

        if (! $user || ! $validPassword || $isPlaceholderPassword) {
            $this->auditFailure('auth.login.failed', $user?->id);
            $this->addError('credentials', 'Thông tin đăng nhập không hợp lệ hoặc tài khoản chưa được kích hoạt đầy đủ.');
            $this->reset('password');
            return;
        }

        RateLimiter::clear($key);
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
