<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerWork;
use App\Models\NovaCustomerAppointment;
use App\Models\NovaCustomerNeed;
use App\Models\NovaStaffProfile;
use App\Models\NovaTask;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NovaCrmDemoSeeder extends Seeder
{
    /** Seed synthetic CRM fixtures only on the developer's local loopback database. */
    public function run(): void
    {
        $host = (string) config('database.connections.mysql.host');
        if (! app()->environment('local') || ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('NOVA CRM demo data is allowed only in APP_ENV=local on a loopback MySQL host.');
        }

        $staff = NovaStaffProfile::query()->whereIn('staff_code', [
            'NOVA-DEMO-ADMIN', 'NOVA-DEMO-TPCTV-B', 'NOVA-DEMO-CTV-01', 'NOVA-DEMO-CG-01', 'NOVA-DEMO-TV-01',
        ])->with('user')->get()->keyBy('staff_code');
        foreach (['NOVA-DEMO-ADMIN', 'NOVA-DEMO-TPCTV-B', 'NOVA-DEMO-CTV-01', 'NOVA-DEMO-CG-01', 'NOVA-DEMO-TV-01'] as $code) {
            if (! $staff->has($code) || $staff[$code]->status !== 'active') {
                throw new RuntimeException('Run NovaDemoSeeder and activate its demo profiles before seeding CRM fixtures.');
            }
        }

        DB::transaction(function () use ($staff): void {
            $specs = [
                ['name' => 'Nguyễn An Demo', 'phone' => '0999990101', 'owner' => 'NOVA-DEMO-CTV-01', 'creator' => 'NOVA-DEMO-CTV-01', 'status' => 'new', 'type' => 'sale', 'property' => 'Nhà phố', 'province' => 'Bình Định', 'district' => 'Quy Nhơn', 'budget_from' => 1800000000, 'budget_to' => 2600000000, 'area_from' => 55, 'area_to' => 100],
                ['name' => 'Trần Bình Demo', 'phone' => '0999990102', 'owner' => 'NOVA-DEMO-CTV-01', 'creator' => 'NOVA-DEMO-TPCTV-B', 'status' => 'consulting', 'type' => 'sale', 'property' => 'Đất nền', 'province' => 'Bình Định', 'district' => 'Quy Nhơn', 'budget_from' => 1000000000, 'budget_to' => 1800000000, 'area_from' => 70, 'area_to' => 140],
                ['name' => 'Lê Chi Demo', 'phone' => '0999990103', 'owner' => 'NOVA-DEMO-CG-01', 'creator' => 'NOVA-DEMO-CG-01', 'status' => 'callback', 'type' => 'rent', 'property' => 'Căn hộ', 'province' => 'Đà Nẵng', 'district' => 'Sơn Trà', 'budget_from' => 8000000, 'budget_to' => 15000000, 'area_from' => 45, 'area_to' => 90],
                ['name' => 'Phạm Duy Demo', 'phone' => '0999990104', 'owner' => 'NOVA-DEMO-TV-01', 'creator' => 'NOVA-DEMO-TV-01', 'status' => 'viewing', 'type' => 'sale', 'property' => 'Nhà phố', 'province' => 'Đà Nẵng', 'district' => 'Hải Châu', 'budget_from' => 3000000000, 'budget_to' => 5000000000, 'area_from' => 60, 'area_to' => 120],
            ];

            foreach ($specs as $spec) {
                $owner = $staff[$spec['owner']]->user;
                $creator = $staff[$spec['creator']]->user;
                $customer = Customer::query()->firstOrCreate(
                    ['phone' => $spec['phone']],
                    ['code' => Customer::generateCode(), 'name' => $spec['name'], 'status' => 'khach_mua_o', 'assigned_user_id' => $owner->id, 'budget_from' => $spec['budget_from'], 'budget_to' => $spec['budget_to'], 'description' => 'Dữ liệu minh họa NOVA, không phải khách hàng thật.']
                );
                $customer->forceFill(['name' => $spec['name'], 'assigned_user_id' => $owner->id, 'budget_from' => $spec['budget_from'], 'budget_to' => $spec['budget_to'], 'description' => 'Dữ liệu minh họa NOVA, không phải khách hàng thật.'])->save();

                $need = NovaCustomerNeed::query()->firstOrCreate(
                    ['customer_id' => $customer->id, 'source' => 'NOVA demo'],
                    ['transaction_type' => $spec['type'], 'lifecycle_status' => $spec['status'], 'property_type' => $spec['property'], 'province_name' => $spec['province'], 'district_name' => $spec['district'], 'budget_from' => $spec['budget_from'], 'budget_to' => $spec['budget_to'], 'area_from' => $spec['area_from'], 'area_to' => $spec['area_to'], 'criteria_notes' => 'Tiêu chí giả lập để dựng màn hình; cần nhân viên xác nhận khi sử dụng.', 'is_active' => true, 'created_by_user_id' => $creator->id]
                );

                $taskSpecs = [
                    ['title' => 'NOVA DEMO · Gọi xác nhận nhu cầu · ' . $spec['phone'], 'description' => 'Xác nhận lại ngân sách, khu vực và thời gian dự kiến.', 'assignee' => $owner->id, 'status' => 'open', 'due_at' => now()->addHours(5), 'remind_at' => now()->addHours(3), 'completed_at' => null],
                    ['title' => 'NOVA DEMO · Chuẩn bị phương án phù hợp · ' . $spec['phone'], 'description' => 'Rà soát các tiêu chí và cập nhật kết quả chăm sóc.', 'assignee' => $creator->id, 'status' => 'in_progress', 'due_at' => now()->subHours(2), 'remind_at' => now()->subHours(4), 'completed_at' => null],
                    ['title' => 'NOVA DEMO · Ghi nhận cuộc gọi đầu tiên · ' . $spec['phone'], 'description' => 'Đã trao đổi các tiêu chí ban đầu với khách demo.', 'assignee' => $owner->id, 'status' => 'completed', 'due_at' => now()->subDay(), 'remind_at' => now()->subDay()->subHour(), 'completed_at' => now()->subHours(3)],
                ];
                foreach ($taskSpecs as $taskData) {
                    NovaTask::query()->updateOrCreate(
                        ['title' => $taskData['title']],
                        ['description' => $taskData['description'], 'customer_id' => $customer->id, 'customer_need_id' => $need->id, 'assignee_user_id' => $taskData['assignee'], 'created_by_user_id' => $creator->id, 'status' => $taskData['status'], 'due_at' => $taskData['due_at'], 'remind_at' => $taskData['remind_at'], 'completed_at' => $taskData['completed_at']]
                    );
                }

                NovaCustomerAppointment::query()->firstOrCreate(
                    ['customer_id' => $customer->id, 'customer_need_id' => $need->id, 'created_by_user_id' => $creator->id, 'notes' => 'NOVA demo appointment'],
                    ['scheduled_at' => now()->addDay()->setTime(9, 30), 'appointment_type' => 'call', 'location' => null, 'status' => 'scheduled']
                );
                CustomerWork::query()->firstOrCreate(
                    ['customer_id' => $customer->id, 'content' => 'NOVA DEMO · Đã ghi nhận nhu cầu và lịch liên hệ đầu tiên.'],
                    ['user_id' => $creator->id, 'work_date' => today(), 'progress' => 'Đang chăm sóc']
                );
                CustomerWork::query()->firstOrCreate(
                    ['customer_id' => $customer->id, 'content' => 'NOVA DEMO · Hoàn thành: Ghi nhận cuộc gọi đầu tiên · ' . $spec['phone']],
                    ['user_id' => $owner->id, 'work_date' => today()->subDay(), 'progress' => 'Hoàn thành']
                );
            }
        });
    }
}
