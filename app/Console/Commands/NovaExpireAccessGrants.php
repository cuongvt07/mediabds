<?php

namespace App\Console\Commands;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaNotification;
use App\Models\RealEstateListing;
use Illuminate\Console\Command;

/**
 * Grants stop working by themselves the moment `expires_at` passes (they are checked live); this command only makes
 * the end visible: one audit row and one inbox notice per grant, written once.
 */
class NovaExpireAccessGrants extends Command
{
    protected $signature = 'nova:expire-access-grants';

    protected $description = 'Ghi nhật ký và thông báo khi quyền xem thông tin chủ nhà hết hạn.';

    public function handle(): int
    {
        $done = 0;
        NovaAccessRequest::query()->where('status', 'approved')->whereNull('revoked_at')->whereNull('expiry_logged_at')
            ->where('expires_at', '<=', now())->orderBy('id')->limit(200)->get()->each(function (NovaAccessRequest $grant) use (&$done) {
                $claimed = NovaAccessRequest::query()->whereKey($grant->id)->whereNull('expiry_logged_at')->update(['expiry_logged_at' => now()]);
                if (! $claimed) return;
                $listing = RealEstateListing::query()->find($grant->listing_id);
                NovaAuditLog::query()->create([
                    'actor_user_id' => $grant->requester_id, 'event' => 'access.expired', 'subject_type' => RealEstateListing::class, 'subject_id' => $grant->listing_id,
                    'new_values' => ['access_request_id' => $grant->id, 'listing_code' => $listing?->code, 'expired_at' => $grant->expires_at?->toDateTimeString()], 'created_at' => now(),
                ]);
                NovaNotification::query()->firstOrCreate(['dedupe_key' => 'access-expired:' . $grant->id], [
                    'recipient_user_id' => $grant->requester_id, 'type' => 'access_decision',
                    'title' => ($grant->permission === 'document.view' ? 'Quyền xem giấy tờ gốc' : 'Quyền xem thông tin chủ nhà') . ' đã hết hạn',
                    'body' => ($grant->permission === 'document.view' ? 'Quyền xem giấy tờ gốc' : 'Quyền xem thông tin liên hệ') . ($listing ? ' của sản phẩm ' . $listing->code : '') . ' đã hết hạn. Gửi yêu cầu mới nếu cần xem lại.',
                ]);
                $done++;
            });
        $this->info("Đã ghi nhận {$done} quyền hết hạn.");

        return self::SUCCESS;
    }
}
