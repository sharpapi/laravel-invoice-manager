<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Support;

/**
 * Thin accessor over the package configuration so model classes, the table
 * prefix and import behaviour can be resolved (and overridden) from one place.
 *
 * @api
 */
final class Config
{
    /**
     * The configured table prefix (defaults to "invoice_").
     */
    public static function tablePrefix(): string
    {
        return (string) config('sharpapi-invoice-manager.table_prefix', 'invoice_');
    }

    /**
     * Prefix a base table name with the configured prefix.
     */
    public static function table(string $name): string
    {
        return self::tablePrefix().$name;
    }

    /**
     * Resolve a configured model class by its short key (invoice, party,
     * line_item, tax_detail, bank_detail), falling back to the package default.
     *
     * @param  class-string  $default
     * @return class-string
     */
    public static function model(string $key, string $default): string
    {
        /** @var class-string $class */
        $class = config("sharpapi-invoice-manager.models.$key", $default);

        return $class;
    }

    /**
     * The on-duplicate strategy: update|skip|new.
     */
    public static function onDuplicate(): string
    {
        return (string) config('sharpapi-invoice-manager.import.on_duplicate', 'update');
    }

    /**
     * Seconds added to the SharpAPI polling wait when no explicit job timeout
     * is configured.
     */
    public const JOB_TIMEOUT_MARGIN = 60;

    /**
     * The ParseAndStoreInvoiceJob timeout in seconds: queue.timeout when set,
     * otherwise the parser's polling wait plus JOB_TIMEOUT_MARGIN.
     */
    public static function jobTimeout(): int
    {
        $timeout = config('sharpapi-invoice-manager.queue.timeout');

        if ($timeout !== null && $timeout !== '') {
            return max(1, (int) $timeout);
        }

        $pollingWait = (int) config('sharpapi-invoice-parser.api_job_status_polling_wait', 180);

        return max(1, $pollingWait) + self::JOB_TIMEOUT_MARGIN;
    }

    /**
     * How many times ParseAndStoreInvoiceJob may be attempted (queue.tries,
     * default 1). Each attempt re-submits the invoice to SharpAPI.
     */
    public static function jobTries(): int
    {
        return max(1, (int) config('sharpapi-invoice-manager.queue.tries', 1));
    }
}
