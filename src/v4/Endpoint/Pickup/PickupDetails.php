<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * "pickupDetails" of a pickup order. Bring wants weightInGrams either here
 * (total, "applicable for pickup in Nordics") or on packages/pallets — not
 * both (PICKUP-INPUT-016).
 */
final class PickupDetails
{
    public function __construct(
        public readonly ?PickupPackages $packages = null,
        public readonly ?PickupUnits $pallets = null,
        public readonly ?PickupUnits $postContainers = null,
        public readonly ?int $weightInGrams = null,
    ) {
        if ($weightInGrams !== null && ($packages?->weightInGrams !== null || $pallets?->weightInGrams !== null)) {
            throw new InvalidArgumentException(
                'PickupDetails: give weightInGrams either on pickupDetails or on packages/pallets, not both.',
            );
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = [];
        if ($this->packages !== null) {
            $a['packages'] = $this->packages->toArray();
        }
        if ($this->pallets !== null) {
            $a['pallets'] = $this->pallets->toArray();
        }
        if ($this->postContainers !== null) {
            $a['postContainers'] = $this->postContainers->toArray();
        }
        if ($this->weightInGrams !== null) {
            $a['weightInGrams'] = $this->weightInGrams;
        }

        return $a;
    }
}
