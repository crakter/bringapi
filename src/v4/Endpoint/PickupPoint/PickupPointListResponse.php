<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\Address\Field;

/** A `ListDto`: {"pickupPoint": [...], "attribution": {...}}. */
final class PickupPointListResponse
{
    /**
     * @param list<PickupPoint>   $pickupPoints
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly array $pickupPoints,
        public readonly array $raw,
        /**
         * Present when the distances come from data whose licence requires
         * a credit; show it wherever the distances are shown.
         */
        public readonly ?Attribution $attribution = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $key = isset($decoded['pickupPoint']) ? 'pickupPoint' : 'pickupPoints';
        $attribution = Field::object($decoded, 'attribution');

        return new self(
            array_map(PickupPoint::fromArray(...), Field::objects($decoded, $key)),
            $decoded,
            $attribution === null ? null : Attribution::fromArray($attribution),
        );
    }
}
