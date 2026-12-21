<?php

namespace App\Services;

use App\Models\RealEstateListing;
use App\Models\User;

/** Fake, config-driven rules for the preview server. See config/nova_demo.php; disabled unless NOVA_DEMO_RULES=true. */
class NovaDemoRules
{
    public const SPLIT_LABELS = [
        'source' => 'Người lấy nguồn', 'seller' => 'Người chốt giao dịch', 'team_lead' => 'Trưởng nhóm',
        'expert' => 'Chuyên gia', 'company' => 'Công ty',
    ];

    public function enabled(): bool
    {
        return (bool) config('nova_demo.enabled');
    }

    public function version(): string
    {
        return (string) config('nova_demo.policy_version');
    }

    public static function priceInVnd(float $price, ?string $unit): float
    {
        return match ($unit) { 'Tỷ' => $price * 1_000_000_000, 'Triệu' => $price * 1_000_000, default => $price };
    }

    /**
     * DENY beats any grant. Returns the first matching rule or null. Admin is exempt.
     * @return array{rule: string, message: string}|null
     */
    public function deny(User $actor, RealEstateListing $listing, string $action): ?array
    {
        if ($actor->hasNovaRole(['admin'])) return null;

        // Admin-managed rules (stored in the database) apply whether or not the demo rule set is switched on.
        $viewAction = str_replace('.request', '.view', $action);
        if (in_array($viewAction, ['contact.view', 'document.view'], true) && $rule = app(NovaDenyRuleService::class)->match($actor, $listing, $viewAction)) {
            return ['rule' => 'R' . $rule->id . '-deny-rule', 'message' => 'Quyền này đang bị Admin chặn (' . $rule->reason . '). Liên hệ Admin nếu cần xem lại.'];
        }

        if (! $this->enabled()) return null;

        $limit = (float) config('nova_demo.deny.high_value_vnd');
        if (self::priceInVnd((float) $listing->price, $listing->price_unit) >= $limit) {
            return ['rule' => 'D1-high-value', 'message' => 'Sản phẩm từ ' . number_format($limit / 1_000_000_000, 0) . ' tỷ trở lên: thông tin chủ nhà và giấy tờ gốc chỉ Admin được xem (chính sách demo ' . $this->version() . ').'];
        }

        if (in_array($action, ['contact.view', 'document.view'], true)) {
            $start = (int) config('nova_demo.deny.quiet_hours.start');
            $end = (int) config('nova_demo.deny.quiet_hours.end');
            $hour = (int) now()->format('G');
            if ($hour >= $start || $hour < $end) {
                return ['rule' => 'D2-quiet-hours', 'message' => sprintf('Ngoài giờ làm việc (%02d:00–%02d:00) không được xem thông tin chủ nhà hay giấy tờ gốc; Admin vẫn xem được (chính sách demo %s).', $start, $end, $this->version())];
            }
        }
        return null;
    }

    /** @return list<array{key: string, label: string, percent: float, amount: float}> */
    public function split(float $dealVnd): array
    {
        $commission = $dealVnd * (float) config('nova_demo.commission.rate_of_price');
        $lines = [];
        foreach ((array) config('nova_demo.commission.split') as $key => $percent) {
            $lines[] = ['key' => $key, 'label' => self::SPLIT_LABELS[$key] ?? $key, 'percent' => (float) $percent, 'amount' => round($commission * $percent / 100)];
        }
        return $lines;
    }

    public function commission(float $dealVnd): float
    {
        return round($dealVnd * (float) config('nova_demo.commission.rate_of_price'));
    }

    public function sharePercent(string $key): float
    {
        return (float) (config('nova_demo.commission.split')[$key] ?? 0);
    }

    public function kpiTarget(string $role): int
    {
        return (int) (config('nova_demo.kpi_monthly_target')[$role] ?? 0);
    }
}
