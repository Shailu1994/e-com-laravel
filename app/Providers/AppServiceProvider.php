<?php

namespace App\Providers;

use App\Domain\Catalog\Contracts\ProductRepository;
use App\Domain\Catalog\EloquentProductRepository;
use App\Domain\Identity\PermissionName;
use App\Domain\Identity\RoleName;
use App\Domain\Ordering\Events\OrderPlaced;
use App\Domain\Ordering\Listeners\QueueOrderPipeline;
use App\Domain\Ordering\Shipping\FlatRateShipping;
use App\Domain\Ordering\Shipping\FreeOverThresholdShipping;
use App\Domain\Ordering\Shipping\ShippingMethod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProductRepository::class, EloquentProductRepository::class);

        $this->app->bind(ShippingMethod::class, function (): ShippingMethod {
            return new FreeOverThresholdShipping(new FlatRateShipping(99), 50000);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();

        Event::listen(OrderPlaced::class, QueueOrderPipeline::class);
    }

    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user): ?bool {
            return $user->hasRole(RoleName::SuperAdmin) ? true : null;
        });

        foreach (PermissionName::cases() as $permission) {
            Gate::define($permission->value, function (User $user) use ($permission): bool {
                return $user->hasPermission($permission);
            });
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
