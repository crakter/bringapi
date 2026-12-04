<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * A list price or a net (agreement) price of a service (`PriceType`).
 */
final class PriceDetails
{
    /**
     * @param list<AdditionalServicePrice> $additionalServices
     * @param bool                         $netPriceFailed     net prices only: the net price could not be calculated,
     *                                                         so it equals the list price or is only partly discounted
     */
    public function __construct(
        public readonly ?Amount $withAdditionalServices,
        public readonly ?Amount $withoutAdditionalServices,
        public readonly array $additionalServices,
        public readonly ?string $currency,
        public readonly bool $netPriceFailed = false,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            withAdditionalServices: Amount::fromMixed($a['priceWithAdditionalServices'] ?? null),
            withoutAdditionalServices: Amount::fromMixed($a['priceWithoutAdditionalServices'] ?? null),
            additionalServices: Field::list($a['additionalServices'] ?? null, AdditionalServicePrice::fromArray(...)),
            currency: Field::string($a['currencyCode'] ?? null),
            netPriceFailed: Field::bool($a['netPriceFailed'] ?? null) ?? false,
        );
    }

    public static function fromMixed(mixed $a): ?self
    {
        return \is_array($a) ? self::fromArray($a) : null;
    }

    /** The total: with the requested additional services when Bring priced them, else without. */
    public function total(): ?Amount
    {
        return $this->withAdditionalServices ?? $this->withoutAdditionalServices;
    }
}
