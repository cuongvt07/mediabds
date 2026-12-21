<?php

namespace App\Http\Controllers\Nova;

use App\Http\Controllers\Controller;
use App\Models\NovaAuditLog;
use App\Models\NovaListingWorkflow;
use App\Models\RealEstateListing;
use App\Services\NovaAccessService;
use App\Services\NovaDemoRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Streams an original PDF attached at intake. Same gate as the owner's contact details (Admin, the source/owner, or an
 * active approved grant), subject to the DENY rules, and every attempt is written to the audit log. The storage path is
 * never exposed: the URL only carries the listing id and the position of the file.
 */
class DocumentController extends Controller
{
    public function show(Request $request, int $listing, int $index, NovaAccessService $access, NovaDemoRules $rules)
    {
        $actor = $request->user();
        $model = RealEstateListing::query()->novaInventory()->whereKey($listing)->firstOrFail();
        $workflow = NovaListingWorkflow::query()->where('listing_id', $model->id)->firstOrFail();
        $paths = NovaAccessService::documentPaths($workflow);
        abort_unless(isset($paths[$index]), 404);
        try { $access->throttleSensitive($actor, $model, 'document'); } catch (AuthorizationException $e) { abort(429, $e->getMessage()); }

        $log = fn (string $event, array $new, ?string $reason = null) => NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => RealEstateListing::class, 'subject_id' => $model->id,
            'reason' => $reason, 'new_values' => $new + ($rules->enabled() ? ['policy' => $rules->version()] : []),
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now(),
        ]);

        if ($deny = $rules->deny($actor, $model, 'document.view')) {
            $log('access.document_denied', ['listing_code' => $model->code, 'document' => $index, 'rule' => $deny['rule']], $deny['message']);
            abort(403, $deny['message']);
        }
        if (! $access->canViewDocument($actor, $model)) {
            $log('access.document_denied', ['listing_code' => $model->code, 'document' => $index], 'Không có quyền xem giấy tờ gốc.');
            abort(403, 'Bạn chưa có quyền xem giấy tờ gốc. Hãy xin quyền xem giấy tờ gốc trong chi tiết sản phẩm và chờ Admin duyệt.');
        }
        abort_unless(Storage::disk('local')->exists($paths[$index]), 404);

        $log('access.document_viewed', ['listing_code' => $model->code, 'document' => $index]);

        return Storage::disk('local')->response($paths[$index], 'giay-to-' . ($index + 1) . '.pdf', [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="giay-to-' . ($index + 1) . '.pdf"',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
