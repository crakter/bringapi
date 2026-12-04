<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/** The price of one requested value added service (`AdditionalServicePriceType`). */
final class AdditionalServicePrice
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $description,
        public readonly ?string $codeFromProductionSystem,
        public readonly ?Amount $price,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            id: Field::string($a['additionalServiceId'] ?? null) ?? '',
            description: Field::string($a['additionalServiceDescription'] ?? null),
            codeFromProductionSystem: Field::string($a['additionalServiceCodeFromProductionSystem'] ?? null),
            price: Amount::fromMixed($a['additionalServicePrice'] ?? null),
        );
    }
}
