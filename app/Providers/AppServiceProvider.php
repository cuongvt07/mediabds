<?php

namespace App\Providers;

use App\Models\RealEstateListing;
use App\Models\User;
use App\Policies\ListingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(RealEstateListing::class, ListingPolicy::class);

        // Livewire update calls skip route middleware unless listed here; this keeps the forced password change (and
        // suspended/ended profiles) from being bypassed through a page that was already open.
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\EnsureNovaStaffAccess::class]);

        Gate::define('nova.access', fn (User $user): bool =>
            $user->hasActiveNovaProfile()
            && $user->hasVerifiedNovaSession()
        );

        Gate::define('nova.admin', fn (User $user): bool =>
            $user->hasNovaRole(['admin'])
            && $user->hasVerifiedNovaSession()
        );

        Gate::define('nova.role', fn (User $user, array $roles): bool =>
            $user->hasNovaRole($roles)
            && $user->hasVerifiedNovaSession()
        );
    }
}
