<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\BoardCase;
use App\Models\Contact;
use App\Models\CrmCase;
use App\Models\Customer;
use App\Models\User;
use App\Observers\BoardCaseObserver;
use App\Observers\ContactObserver;
use App\Observers\CrmCaseObserver;
use App\Observers\CustomerObserver;
use App\Observers\UserObserver;
use App\Plugins\PluginManager;
use App\Support\HookManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(HookManager::class);

        $this->app->singleton(PluginManager::class, fn ($app): PluginManager => new PluginManager(
            $app->make(HookManager::class),
            (string) config('crm.plugins_path'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Customer::observe(CustomerObserver::class);
        BoardCase::observe(BoardCaseObserver::class);
        Contact::observe(ContactObserver::class);
        CrmCase::observe(CrmCaseObserver::class);
        User::observe(UserObserver::class);

        $this->app->make(PluginManager::class)->boot();
    }
}
