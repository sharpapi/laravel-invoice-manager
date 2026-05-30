<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Support;

use Carbon\Carbon;
use Illuminate\Support\Arr as IlluminateArr;
use Throwable;

/**
 * Safe getters and value coercion for mapping SharpAPI result JSON onto
 * database columns. Every helper is null safe and treats empty strings as null,
 * so a missing or blank field never throws and never stores noise.
 *
 * @api
 */
final class Arr
{
    /**
     * Safe nested getter using "dot" notation. Returns $default when the key is
     * missing. Empty strings are NOT coerced here so callers can decide.
     */
    public static function get(array $data, string $key, mixed $default = null): mixed
    {
        return IlluminateArr::get($data, $key, $default);
    }

    /**
     * Trimmed string or null. Empty / whitespace-only strings become null.
     */
    public static function string(array $data, string $key): ?string
    {
        $value = self::get($data, $key);

        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Numeric value or null. Accepts ints, floats and numeric strings.
     */
    public static function number(array $data, string $key): int|float|null
    {
        $value = self::get($data, $key);

        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return $value + 0;
        }

        return null;
    }

    /**
     * Nullable boolean. Leaves real booleans intact, coerces common truthy /
     * falsy strings, and returns null for blanks.
     */
    public static function bool(array $data, string $key): ?bool
    {
        $value = self::get($data, $key);

        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
     * Date string coerced to a Carbon instance, or null for blanks / invalid.
     */
    public static function date(array $data, string $key): ?Carbon
    {
        $value = self::string($data, $key);

        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Nested group as array, or null when missing / empty. Useful for the JSON
     * blob columns (references, e_invoice, payment, logistics, ...).
     */
    public static function arrayOrNull(array $data, string $key): ?array
    {
        $value = self::get($data, $key);

        if (! is_array($value) || $value === []) {
            return null;
        }

        return $value;
    }
}
