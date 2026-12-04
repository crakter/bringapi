<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * parties.pickupPoint of a consignment: the pickup point (or parcel locker)
 * the recipient collects from, as returned by the Pickup Point API.
 * Bring needs both id and country code (PICKUP-INPUT-011).
 */
final class BookingPickupPoint
{
    public function __construct(
        public readonly string $id,
        public readonly Country $countryCode,
    ) {
        if ($id === '') {
            throw new InvalidArgumentException('BookingPickupPoint: id must not be empty.');
        }
    }

    /** @return array{id: string, countryCode: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'countryCode' => $this->countryCode->value];
    }
}
