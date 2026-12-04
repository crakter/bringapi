<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * Reads typed values out of a decoded Shipping Guide response.
 *
 * @internal
 */
final class Field
{
    private function __construct()
    {
    }

    public static function string(mixed $v): ?string
    {
        return \is_scalar($v) ? (string) $v : null;
    }

    public static function int(mixed $v): ?int
    {
        return is_numeric($v) ? (int) $v : null;
    }

    public static function bool(mixed $v): ?bool
    {
        return \is_bool($v) ? $v : null;
    }

    /**
     * The array entries of a list, each passed to $map.
     *
     * @template T
     *
     * @param callable(array<mixed, mixed>): T $map
     *
     * @return list<T>
     */
    public static function list(mixed $v, callable $map): array
    {
        $out = [];
        if (\is_array($v)) {
            foreach ($v as $item) {
                if (\is_array($item)) {
                    $out[] = $map($item);
                }
            }
        }

        return $out;
    }
}
