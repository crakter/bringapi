<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Typed accessors for decoded Modify Delivery JSON.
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

    /** @return list<string> */
    public static function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            $s = self::string($item);
            if ($s !== null) {
                $out[] = $s;
            }
        }

        return $out;
    }

    /** @return array<mixed, mixed>|null */
    public static function object(mixed $value): ?array
    {
        return is_array($value) ? $value : null;
    }
}
