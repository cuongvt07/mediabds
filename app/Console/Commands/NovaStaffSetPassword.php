<?php

namespace App\Console\Commands;

use App\Models\NovaAuditLog;
use App\Models\NovaStaffProfile;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NovaStaffSetPassword extends Command
{
    protected $signature = 'nova:staff:set-password {userId : Existing users.id linked to the Nova staff profile}';

    protected $description = 'Set the shared account password for a staff profile without exposing it in application logs';

    public function handle(): int
    {
        if (! NovaStaffProfile::query()->exists()) {
            $this->error('Chưa có hồ sơ NOVA.');
            return self::FAILURE;
        }

        $profile = NovaStaffProfile::query()->with('user')->where('user_id', $this->argument('userId'))->first();
        if (! $profile || ! $profile->user) {
            $this->error('Không tìm thấy hồ sơ NOVA được liên kết với tài khoản này.');
            return self::FAILURE;
        }
        if ($profile->status === 'ended') {
            $this->error('Không thể đặt lại mật khẩu cho hồ sơ đã ngừng hợp tác.');
            return self::FAILURE;
        }

        $password = $this->secret('Nhập mật khẩu cá nhân mới (ít nhất 12 ký tự)');
        $confirmation = $this->secret('Nhập lại mật khẩu');
        if (! is_string($password) || mb_strlen($password) < 12 || ! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Mật khẩu cần ít nhất 12 ký tự và hai lần nhập phải trùng nhau.');
            return self::FAILURE;
        }

        if (! $this->confirm("Đổi mật khẩu dùng chung cho {$profile->user->name} / {$profile->staff_code}?")) {
            $this->comment('Đã hủy, không thay đổi dữ liệu.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($profile, $password): void {
            User::query()->whereKey($profile->user_id)->lockForUpdate()->firstOrFail()
                ->forceFill(['password' => Hash::make($password), 'remember_token' => null])
                ->save();

            $profile->forceFill(['password_change_required_at' => now()])->save();

            NovaAuditLog::query()->create([
                'actor_user_id' => null,
                'event' => 'staff.password_reset.cli',
                'subject_type' => NovaStaffProfile::class,
                'subject_id' => $profile->id,
                'new_values' => ['user_id' => $profile->user_id, 'staff_code' => $profile->staff_code, 'must_change_on_next_login' => true],
                'reason' => 'Đặt mật khẩu qua CLI; không ghi mật khẩu vào audit log.',
                'created_at' => now(),
            ]);
        });

        $this->info('Đã đổi mật khẩu. Mật khẩu không được lưu hoặc hiển thị trong log.');
        return self::SUCCESS;
    }
}
