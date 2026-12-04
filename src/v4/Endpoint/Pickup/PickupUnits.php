<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * pickupDetails.pallets or pickupDetails.postContainers of a pickup order:
 * a count with an optional weight.
 */
final class PickupUnits
{
    public function __construct(
        public readonly int $count,
        public readonly ?int $weightInGrams = null,
    ) {
        if ($count < 0) {
            throw new InvalidArgumentException('PickupUnits: count must be >= 0.');
        }
    }

    /** @return array{count: int, weightInGrams?: int} */
    public function toArray(): array
    {
        $a = ['count' => $this->count];
        if ($this->weightInGrams !== null) {
            $a['weightInGrams'] = $this->weightInGrams;
        }

        return $a;
    }
}
