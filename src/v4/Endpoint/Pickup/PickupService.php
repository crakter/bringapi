<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

/**
 * The pickup service of an ad hoc pickup order ("service" in
 * POST /pickup/api/create).
 */
enum PickupService: string
{
    /** Business parcels and pallets in Norway, Sweden and Denmark. */
    case PARCEL = 'PARCEL';

    /** Cargo/freight pickup (Norway: 5400, and 5100 not booked via the Booking API). */
    case CARGO = 'CARGO';
}
