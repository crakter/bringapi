<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/** An amount of a Shipping Guide price (`DetailedPriceType`): with and without VAT, and the VAT. */
final class Amount
{
    public function __construct(
        public readonly ?float $withVat,
        public readonly ?float $withoutVat,
        public readonly ?float $vat,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            withVat: self::number($a['amountWithVAT'] ?? null),
            withoutVat: self::number($a['amountWithoutVAT'] ?? null),
            vat: self::number($a['vat'] ?? null),
        );
    }

    /** An array from the response, or null when it is not one. */
    public static function fromMixed(mixed $a): ?self
    {
        return \is_array($a) ? self::fromArray($a) : null;
    }

    /** A number as Bring writes it: a number, a numeric string, or {"value": …}. */
    public static function number(mixed $raw): ?float
    {
        if (\is_array($raw)) {
            $raw = $raw['value'] ?? null;
        }

        return is_numeric($raw) ? (float) $raw : null;
    }
}
