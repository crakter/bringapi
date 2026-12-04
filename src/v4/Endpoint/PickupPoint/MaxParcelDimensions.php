<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\Address\Field;

/**
 * `maxParcelDimensions` of a pickup point (given for Pakkeboks parcel
 * lockers in Norway). Bring's docs do not state the unit.
 */
final class MaxParcelDimensions
{
    public function __construct(
        public readonly float $length,
        public readonly float $width,
        public readonly float $height,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): ?self
    {
        $length = Field::float($a, 'length');
        $width = Field::float($a, 'width');
        $height = Field::float($a, 'height');
        if ($length === null || $width === null || $height === null) {
            return null;
        }

        return new self($length, $width, $height);
    }
}
