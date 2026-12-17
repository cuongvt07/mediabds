<?php

namespace App\Console\Commands;

use App\Models\NovaTask;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NovaDispatchReminders extends Command
{
    protected $signature = 'nova:dispatch-reminders';

    protected $description = 'Create in-app notifications for due NOVA task reminders';

    public function handle(): int
    {
        $now = now();
        $inserted = 0;

        NovaTask::query()
            ->with('assignee.novaStaffProfile')
            ->whereIn('status', ['open', 'in_progress'])
            ->whereNotNull('remind_at')
            ->where('remind_at', '<=', $now)
            ->whereHas('assignee.novaStaffProfile', fn ($query) => $query->where('status', 'active'))
            ->orderBy('id')
            ->chunkById(200, function ($tasks) use (&$inserted, $now): void {
                $rows = [];
                foreach ($tasks as $task) {
                    $remindAt = $task->remind_at;
                    $rows[] = [
                        'recipient_user_id' => $task->assignee_user_id,
                        'task_id' => $task->id,
                        'type' => 'task_reminder',
                        'dedupe_key' => 'task:' . $task->id . ':remind:' . $remindAt->format('YmdHis'),
                        'title' => $task->title,
                        'body' => 'Đã đến thời điểm nhắc công việc đã giao cho bạn.',
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $inserted += DB::table('nova_notifications')->insertOrIgnore($rows);
            });

        $this->info("Created {$inserted} in-app reminder(s).");

        return self::SUCCESS;
    }
}
