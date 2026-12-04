<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * Type-safe readers for decoded Bring JSON. Bring omits or nulls optional
 * fields freely, so every reader returns null (or an empty list) instead
 * of failing on a missing or mistyped value.
 *
 * @internal
 */
final class ResponseValue
{
    private function __construct()
    {
    }

    public static function string(mixed $v): ?string
    {
        if (is_string($v)) {
            return $v;
        }
        if (is_int($v) || is_float($v)) {
            return (string) $v;
        }

        return null;
    }

    public static function int(mixed $v): ?int
    {
        if (is_int($v)) {
            return $v;
        }
        if (is_float($v) || (is_string($v) && is_numeric($v))) {
            return (int) $v;
        }

        return null;
    }

    public static function float(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        if (is_string($v) && is_numeric($v)) {
            return (float) $v;
        }

        return null;
    }

    public static function bool(mixed $v): ?bool
    {
        return is_bool($v) ? $v : null;
    }

    public static function dateTime(mixed $v): ?\DateTimeImmutable
    {
        if (!is_string($v) || $v === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($v);
        } catch (\Exception) {
            return null;
        }
    }

    /** @return array<mixed, mixed>|null */
    public static function map(mixed $v): ?array
    {
        return is_array($v) ? $v : null;
    }

    /** @return list<array<mixed, mixed>> */
    public static function listOfMaps(mixed $v): array
    {
        $out = [];
        if (is_array($v)) {
            foreach ($v as $item) {
                if (is_array($item)) {
                    $out[] = $item;
                }
            }
        }

        return $out;
    }

    /** @return list<string> */
    public static function listOfStrings(mixed $v): array
    {
        $out = [];
        if (is_array($v)) {
            foreach ($v as $item) {
                $s = self::string($item);
                if ($s !== null) {
                    $out[] = $s;
                }
            }
        }

        return $out;
    }
}
