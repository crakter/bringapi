<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * pickupDetails.packages of a pickup order. weightInGrams and volumeInDm3
 * are required for CARGO pickups.
 */
final class PickupPackages
{
    public function __construct(
        public readonly int $count,
        public readonly ?int $weightInGrams = null,
        public readonly int|float|null $volumeInDm3 = null,
    ) {
        if ($count < 0) {
            throw new InvalidArgumentException('PickupPackages: count must be >= 0.');
        }
    }

    /** @return array{count: int, weightInGrams?: int, volumeInDm3?: int|float} */
    public function toArray(): array
    {
        $a = ['count' => $this->count];
        if ($this->weightInGrams !== null) {
            $a['weightInGrams'] = $this->weightInGrams;
        }
        if ($this->volumeInDm3 !== null) {
            $a['volumeInDm3'] = $this->volumeInDm3;
        }

        return $a;
    }
}
