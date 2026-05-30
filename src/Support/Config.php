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
}
