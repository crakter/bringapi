<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Typed reads from decoded Address / Postal Code API JSON.
 *
 * @internal
 */
final class Field
{
    /** @param array<mixed, mixed> $a */
    public static function string(array $a, string $key): ?string
    {
        $v = $a[$key] ?? null;

        return \is_scalar($v) ? (string) $v : null;
    }

    /** @param array<mixed, mixed> $a */
    public static function int(array $a, string $key): ?int
    {
        $v = $a[$key] ?? null;

        return is_numeric($v) ? (int) $v : null;
    }

    /** @param array<mixed, mixed> $a */
    public static function float(array $a, string $key): ?float
    {
        $v = $a[$key] ?? null;

        return is_numeric($v) ? (float) $v : null;
    }

    /** @param array<mixed, mixed> $a */
    public static function bool(array $a, string $key): ?bool
    {
        $v = $a[$key] ?? null;

        return \is_bool($v) ? $v : null;
    }

    /**
     * @param array<mixed, mixed> $a
     * @return array<mixed, mixed>|null
     */
    public static function object(array $a, string $key): ?array
    {
        $v = $a[$key] ?? null;

        return \is_array($v) ? $v : null;
    }

    /**
     * The object elements of a JSON array field; anything else is skipped.
     *
     * @param array<mixed, mixed> $a
     * @return list<array<mixed, mixed>>
     */
    public static function objects(array $a, string $key): array
    {
        $v = $a[$key] ?? null;
        if (!\is_array($v)) {
            return [];
        }
        $out = [];
        foreach ($v as $item) {
            if (\is_array($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    /**
     * The scalar elements of a JSON array field, as strings.
     *
     * @param array<mixed, mixed> $a
     * @return list<string>
     */
    public static function strings(array $a, string $key): array
    {
        $v = $a[$key] ?? null;
        if (!\is_array($v)) {
            return [];
        }
        $out = [];
        foreach ($v as $item) {
            if (\is_scalar($item)) {
                $out[] = (string) $item;
            }
        }

        return $out;
    }
}
