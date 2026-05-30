<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SharpAPI\InvoiceManager\InvoiceManagerServiceProvider;
use SharpAPI\InvoiceParser\InvoiceParserProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            InvoiceParserProvider::class,
            InvoiceManagerServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        // The underlying parser SDK needs a (dummy) key to construct. No HTTP
        // calls are made in the package test suite.
        $app['config']->set('sharpapi-invoice-parser.api_key', 'test-key');
    }

    /**
     * Load the package migrations for every test.
     *
     * @param  Application  $app
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /**
     * Decode the committed SharpAPI result fixture (a list of invoice elements).
     *
     * @return array<int, array>
     */
    protected function fixture(): array
    {
        return json_decode(
            (string) file_get_contents(__DIR__.'/fixtures/invoice_result.json'),
            true
        );
    }
}
