<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

/**
 * Typed accessors for decoded Order Management JSON.
 *
 * @internal
 */
final class Json
{
    private function __construct()
    {
    }

    /** Scalar as string; null for null, arrays and objects. */
    public static function string(mixed $value): ?string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return null;
    }

    /** Number or numeric string as float; null otherwise. */
    public static function float(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }

        return null;
    }

    /** @return array<mixed, mixed> */
    public static function object(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** @return list<array<mixed, mixed>> */
    public static function objectList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }
}
