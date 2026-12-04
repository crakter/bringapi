<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * How one transport leg of a service is driven
 * (`TransportLegEnvironmentalDataType`). Returned with withEnvironmentalData.
 */
final class EnvironmentalData
{
    /**
     * @param string     $transportLeg FIRST_MILE, LINE_HAUL or LAST_MILE
     * @param float|null $electric     share of electric vehicles on the leg
     * @param float|null $bio          share of bio-diesel vehicles on the leg
     */
    public function __construct(
        public readonly string $transportLeg,
        public readonly ?bool $fossilFree,
        public readonly ?bool $nordicSwanEcoLabel,
        public readonly ?string $description,
        public readonly ?float $electric,
        public readonly ?float $bio,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $details = \is_array($a['details'] ?? null) ? $a['details'] : [];

        return new self(
            transportLeg: Field::string($a['transportLeg'] ?? null) ?? '',
            fossilFree: Field::bool($a['fossilFree'] ?? null),
            nordicSwanEcoLabel: Field::bool($a['nordicSwanEcoLabel'] ?? null),
            description: Field::string($a['description'] ?? null),
            electric: Amount::number($details['electric'] ?? null),
            bio: Amount::number($details['bio'] ?? null),
        );
    }
}
