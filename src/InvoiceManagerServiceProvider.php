<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager;

use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Nova;
use SharpAPI\InvoiceManager\Console\ImportInvoiceCommand;
use SharpAPI\InvoiceManager\Nova\InvoiceBankDetail;
use SharpAPI\InvoiceManager\Nova\InvoiceLineItem;
use SharpAPI\InvoiceManager\Nova\InvoiceParty;
use SharpAPI\InvoiceManager\Nova\InvoiceTaxDetail;

/**
 * @api
 */
class InvoiceManagerServiceProvider extends ServiceProvider
{
    /**
     * Register the application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/sharpapi-invoice-manager.php',
            'sharpapi-invoice-manager'
        );
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        // Migrations are always loaded so host apps only need `php artisan migrate`.
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/sharpapi-invoice-manager.php' => config_path('sharpapi-invoice-manager.php'),
            ], 'sharpapi-invoice-manager-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'sharpapi-invoice-manager-migrations');

            $this->commands([
                ImportInvoiceCommand::class,
            ]);
        }

        $this->registerNovaResources();
    }

    /**
     * Register Nova resources only when Nova is installed and enabled in config.
     * Referencing the resource class is deferred behind the class_exists() guard
     * so the package works without laravel/nova present.
     */
    protected function registerNovaResources(): void
    {
        if (! config('sharpapi-invoice-manager.nova.enabled', true)) {
            return;
        }

        if (! class_exists(Nova::class)) {
            return;
        }

        Nova::serving(function (): void {
            /** @var class-string $resource */
            $resource = config('sharpapi-invoice-manager.nova.resource');

            if (! $resource || ! class_exists($resource)) {
                return;
            }

            // Register the main Invoice resource plus its HasMany sub-resources
            // (Nova requires every related resource to be registered).
            Nova::resources(array_values(array_unique([
                $resource,
                InvoiceParty::class,
                InvoiceLineItem::class,
                InvoiceTaxDetail::class,
                InvoiceBankDetail::class,
            ])));
        });
    }
}
