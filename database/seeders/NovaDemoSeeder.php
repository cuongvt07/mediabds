<?php

namespace Database\Seeders;

use App\Models\NovaStaffProfile;
use App\Models\NovaStaffRelationship;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class NovaDemoSeeder extends Seeder
{
    /**
     * Build an isolated, repeatable NOVA staff directory for local UI work.
     * It creates only synthetic users and NOVA relationships; it never edits
     * existing account passwords or calls the application's global seeder.
     */
    public function run(): void
    {
        $host = (string) config('database.connections.mysql.host');
        $database = (string) DB::connection()->getDatabaseName();

        if (! app()->environment('local') || ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('NOVA demo data is allowed only in APP_ENV=local on a loopback MySQL host.');
        }

        if (! Schema::hasTable('users') || ! Schema::hasTable('nova_staff_profiles') || ! Schema::hasTable('nova_staff_relationships')) {
            throw new RuntimeException('Run the additive NOVA foundation migration before seeding demo staff.');
        }

        DB::transaction(function () use ($database): void {
            $specs = [
                'admin' => ['code' => 'NOVA-DEMO-ADMIN', 'name' => 'NOVA Demo Admin', 'phone' => '0000000001', 'role' => 'admin', 'status' => 'active', 'recruiter' => null],
                'lead_ctv_a' => ['code' => 'NOVA-DEMO-TPCTV-A', 'name' => 'Lê Demo — Trưởng nhóm CTV A', 'phone' => '0000000002', 'role' => 'team_lead_ctv', 'status' => 'active', 'recruiter' => 'admin'],
                'lead_ctv_b' => ['code' => 'NOVA-DEMO-TPCTV-B', 'name' => 'Trần Demo — Trưởng nhóm CTV B', 'phone' => '0000000003', 'role' => 'team_lead_ctv', 'status' => 'active', 'recruiter' => 'admin'],
                'ctv_active' => ['code' => 'NOVA-DEMO-CTV-01', 'name' => 'Nguyễn Demo — CTV đang hoạt động', 'phone' => '0000000004', 'role' => 'ctv', 'status' => 'active', 'recruiter' => 'lead_ctv_b'],
                'ctv_training' => ['code' => 'NOVA-DEMO-CTV-02', 'name' => 'Phạm Demo — CTV đào tạo', 'phone' => '0000000005', 'role' => 'ctv', 'status' => 'training', 'recruiter' => 'ctv_active'],
                'ctv_suspended' => ['code' => 'NOVA-DEMO-CTV-03', 'name' => 'Võ Demo — CTV tạm khóa', 'phone' => '0000000006', 'role' => 'ctv', 'status' => 'suspended', 'recruiter' => 'ctv_active'],
                'lead_expert' => ['code' => 'NOVA-DEMO-TPCG', 'name' => 'Đỗ Demo — Trưởng nhóm chuyên gia', 'phone' => '0000000007', 'role' => 'team_lead_expert', 'status' => 'active', 'recruiter' => 'admin'],
                'expert_active' => ['code' => 'NOVA-DEMO-CG-01', 'name' => 'Bùi Demo — Chuyên gia đang hoạt động', 'phone' => '0000000008', 'role' => 'expert', 'status' => 'active', 'recruiter' => 'lead_expert'],
                'consultant' => ['code' => 'NOVA-DEMO-TV-01', 'name' => 'Hoàng Demo — Nhân viên tư vấn', 'phone' => '0000000009', 'role' => 'consultant', 'status' => 'active', 'recruiter' => 'admin'],
            ];

            $users = [];
            foreach ($specs as $key => $spec) {
                $users[$key] = $this->demoUser($database, $spec);
            }

            foreach ($specs as $key => $spec) {
                $user = $users[$key];
                $profile = NovaStaffProfile::query()->where('user_id', $user->id)->first();

                if ($profile && $profile->staff_code !== $spec['code']) {
                    throw new RuntimeException("Demo user {$user->id} already has a non-demo NOVA profile; refusing to overwrite it.");
                }

                $recruiterId = $spec['recruiter'] ? $users[$spec['recruiter']]->id : null;
                NovaStaffProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'staff_code' => $spec['code'],
                        'nova_role' => $spec['role'],
                        'status' => $spec['status'],
                        'recruiter_user_id' => $recruiterId,
                        'created_by_user_id' => $users['admin']->id,
                        'activated_at' => $spec['status'] === 'active' ? now() : null,
                        'notes' => 'Dữ liệu giả lập NOVA cho giao diện local; không phải hồ sơ thật.',
                    ]
                );
            }

            $this->relationship($users['ctv_active'], $users['lead_ctv_b'], 'ctv', 'ended', '2026-06-01', '2026-11-30', $users['admin'], 'Lịch sử demo trước khi điều chuyển.');
            $this->relationship($users['ctv_active'], $users['lead_ctv_a'], 'ctv', 'active', '2026-12-01', null, $users['admin'], 'Quản lý hiện tại trong dữ liệu demo.');
            $this->relationship($users['ctv_suspended'], $users['lead_ctv_a'], 'ctv', 'active', '2026-06-01', null, $users['admin'], 'Giữ lịch sử quản lý trong thời gian tạm khóa.');
            $this->relationship($users['expert_active'], $users['lead_expert'], 'expert', 'active', '2026-06-01', null, $users['admin'], 'Quản lý hiện tại trong dữ liệu demo.');
        });

        $this->command?->info('Đã tạo/cập nhật bộ dữ liệu nhân sự NOVA demo trong database local. Tài khoản dùng mật khẩu ngẫu nhiên; đặt mật khẩu demo bằng nova:staff:set-password khi cần đăng nhập.');
    }

    private function demoUser(string $database, array $spec): User
    {
        $email = Str::slug($spec['code']).'@nova-demo.local';
        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if ((string) $user->phone !== $spec['phone']) {
                throw new RuntimeException("Demo account {$email} has an unexpected phone number; refusing to update it.");
            }

            return $user;
        }

        if (User::query()->where('phone', $spec['phone'])->exists()) {
            throw new RuntimeException("Demo phone {$spec['phone']} is already owned by another account in {$database}; refusing to link it.");
        }

        return User::query()->create([
            'name' => $spec['name'],
            'phone' => $spec['phone'],
            'email' => $email,
            'password' => Hash::make(Str::random(64)),
            'email_verified_at' => now(),
        ]);
    }

    private function relationship(User $staff, User $manager, string $branch, string $status, string $from, ?string $until, User $admin, string $reason): void
    {
        NovaStaffRelationship::query()->firstOrCreate(
            [
                'staff_user_id' => $staff->id,
                'manager_user_id' => $manager->id,
                'branch' => $branch,
                'effective_from' => $from,
            ],
            [
                'status' => $status,
                'effective_until' => $until,
                'requested_by_user_id' => $admin->id,
                'approved_by_user_id' => $admin->id,
                'approved_at' => now(),
                'reason' => $reason,
            ]
        );
    }
}
