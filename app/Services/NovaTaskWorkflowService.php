<?php

namespace App\Services;

use App\Models\CustomerWork;
use App\Models\NovaAuditLog;
use App\Models\NovaNotification;
use App\Models\NovaTask;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NovaTaskWorkflowService
{
    public function transition(User $actor, NovaTask $task, string $targetStatus): NovaTask
    {
        abort_unless(in_array($targetStatus, ['open', 'in_progress', 'completed'], true), 422);

        return DB::transaction(function () use ($actor, $task, $targetStatus): NovaTask {
            $lockedTask = NovaTask::query()->lockForUpdate()->findOrFail($task->id);
            $allowed = [
                'open' => ['in_progress', 'completed'],
                'in_progress' => ['open', 'completed'],
                'completed' => [],
            ];

            abort_unless(in_array($targetStatus, $allowed[$lockedTask->status] ?? [], true), 422);

            $before = $lockedTask->status;
            $lockedTask->forceFill([
                'status' => $targetStatus,
                'completed_at' => $targetStatus === 'completed' ? now() : null,
            ])->save();

            if ($targetStatus === 'completed') {
                NovaNotification::query()->where('task_id', $lockedTask->id)->whereNull('read_at')
                    ->update(['read_at' => now(), 'updated_at' => now()]);
            }

            if ($targetStatus === 'completed' && $lockedTask->customer_id) {
                CustomerWork::query()->create([
                    'customer_id' => $lockedTask->customer_id,
                    'user_id' => $actor->id,
                    'work_date' => today(),
                    'content' => 'Hoàn thành: ' . $lockedTask->title . ($lockedTask->description ? ' — ' . $lockedTask->description : ''),
                    'progress' => 'Hoàn thành',
                ]);
            }

            NovaAuditLog::query()->create([
                'actor_user_id' => $actor->id,
                'event' => 'task.status_changed',
                'subject_type' => NovaTask::class,
                'subject_id' => $lockedTask->id,
                'old_values' => ['status' => $before],
                'new_values' => ['status' => $targetStatus],
            ]);

            return $lockedTask;
        });
    }
}
