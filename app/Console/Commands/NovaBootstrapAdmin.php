<?php

namespace App\Console\Commands;

use App\Models\NovaAuditLog;
use App\Models\NovaStaffProfile;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class NovaBootstrapAdmin extends Command
{
    protected $signature = 'nova:bootstrap-admin {userId : ID of an existing users account} {staffCode : The chosen employee code}';

    protected $description = 'Create the first active NOVA administrator from an existing user account';

    public function handle(): int
    {
        if (! Schema::hasTable('nova_staff_profiles') || ! Schema::hasTable('nova_audit_logs')) {
            $this->error('Chưa có bảng NOVA. Hãy xác nhận đúng môi trường rồi chạy migration trước.');
            return self::FAILURE;
        }

        $user = User::query()->find($this->argument('userId'));
        $staffCode = mb_strtoupper(trim((string) $this->argument('staffCode')));

        if (! $user) {
            $this->error('Không tìm thấy tài khoản users với ID này.');
            return self::FAILURE;
        }

        if ($staffCode === '' || mb_strlen($staffCode) > 64) {
            $this->error('Mã nhân viên phải có từ 1 đến 64 ký tự.');
            return self::FAILURE;
        }

        if (NovaStaffProfile::query()->where('user_id', $user->id)->exists()) {
            $this->error('Tài khoản này đã có hồ sơ NOVA; lệnh bootstrap chỉ dùng khi khởi tạo lần đầu.');
            return self::FAILURE;
        }

        if (NovaStaffProfile::query()->where('staff_code', $staffCode)->exists()) {
            $this->error('Mã nhân viên đã được sử dụng.');
            return self::FAILURE;
        }

        $password = $this->secret('Đặt mật khẩu cá nhân cho tài khoản này');
        $confirmation = $this->secret('Nhập lại mật khẩu');

        if (mb_strlen((string) $password) < 12) {
            $this->error('Mật khẩu phải có ít nhất 12 ký tự.');
            return self::FAILURE;
        }

        if (! is_string($confirmation) || ! hash_equals((string) $password, $confirmation)) {
            $this->error('Hai lần nhập mật khẩu không trùng nhau.');
            return self::FAILURE;
        }

        if (! $this->confirm("Tạo hồ sơ ADMIN NOVA cho {$user->name} (ID {$user->id}, mã {$staffCode})?")) {
            $this->comment('Đã hủy, không thay đổi dữ liệu.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($user, $staffCode, $password): void {
            $user->forceFill(['password' => Hash::make($password)])->save();

            $profile = NovaStaffProfile::query()->create([
                'user_id' => $user->id,
                'staff_code' => $staffCode,
                'nova_role' => 'admin',
                'status' => 'active',
                'created_by_user_id' => $user->id,
                'activated_at' => now(),
            ]);

            NovaAuditLog::query()->create([
                'actor_user_id' => $user->id,
                'event' => 'staff.bootstrap_admin',
                'subject_type' => NovaStaffProfile::class,
                'subject_id' => $profile->id,
                'new_values' => ['user_id' => $user->id, 'staff_code' => $staffCode, 'nova_role' => 'admin'],
                'created_at' => now(),
            ]);
        });

        $this->info('Đã tạo Admin NOVA. Mật khẩu không được lưu hoặc hiển thị trong log.');

        return self::SUCCESS;
    }
}
