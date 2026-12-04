<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

/**
 * Manned pickup point or parcel locker. Responses carry the upper-case
 * value in `pickupPointType`; the `pickupPointType` search filter takes
 * it in lower case ({@see queryValue()}).
 */
enum PickupPointType: string
{
    case MANNED = 'MANNED';
    case LOCKER = 'LOCKER';

    /** The spelling the search endpoints' `pickupPointType` filter expects. */
    public function queryValue(): string
    {
        return strtolower($this->value);
    }
}
