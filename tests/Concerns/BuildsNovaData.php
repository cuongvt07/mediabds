<?php

namespace Tests\Concerns;

use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffProfile;
use App\Models\NovaValuation;
use App\Models\RealEstateListing;
use App\Models\User;

/** Small builders for NOVA feature tests. Every call creates fresh, uniquely numbered rows. */
trait BuildsNovaData
{
    private static int $novaSeq = 0;

    protected function staff(string $role = 'ctv', string $status = 'active', ?string $password = 'Mat-Khau-Rieng-Cua-Toi-2'): User
    {
        $n = ++self::$novaSeq;
        $user = User::query()->create(['name' => "Nhân sự {$n}", 'phone' => sprintf('09%08d', $n), 'password' => $password ?? 'x']);
        NovaStaffProfile::query()->create(['user_id' => $user->id, 'staff_code' => "T-{$role}-{$n}", 'nova_role' => $role, 'status' => $status, 'activated_at' => now()]);

        return $user->fresh('novaStaffProfile');
    }

    /** Marks the current request's session as a verified NOVA sign-in (for code that calls the services directly). */
    protected function verifiedSession(): void
    {
        $store = app('session.store');
        $store->put('nova.auth_verified', true);
        $store->put('nova.auth_verified_at', now()->timestamp);
        request()->setLaravelSession($store);
        // Livewire::test() swaps in a brand new request; keep the verified session attached to it.
        app()->rebinding('request', fn ($app, $request) => $request->setLaravelSession($store));
    }

    protected function verifiedSessionData(): array
    {
        return ['nova.auth_verified' => true, 'nova.auth_verified_at' => now()->timestamp];
    }

    /** An approved, valued listing in NOVA inventory sourced by $source. */
    protected function inventoryListing(User $source, float $price = 2, string $unit = 'Tỷ', array $media = []): RealEstateListing
    {
        $n = ++self::$novaSeq;
        $listing = new RealEstateListing();
        $listing->forceFill(['title' => "Nhà thử {$n}", 'code' => "T-SP-{$n}", 'price' => $price, 'price_unit' => $unit])->save();
        $workflow = new NovaListingWorkflow();
        $workflow->forceFill([
            'listing_id' => $listing->id, 'status' => 'approved', 'source_user_id' => $source->id, 'owner_user_id' => $source->id,
            'owner_name' => 'Chủ nhà thử', 'owner_phone' => '0912345678', 'media_paths' => $media, 'approved_at' => now(),
        ])->save();
        $valuation = new NovaValuation();
        $valuation->forceFill(['listing_id' => $listing->id, 'valuation_type' => 'approved_final', 'status' => 'approved', 'amount' => 1])->save();

        return $listing->fresh();
    }
}
