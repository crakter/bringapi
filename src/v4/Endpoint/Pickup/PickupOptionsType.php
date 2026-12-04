<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

/**
 * Shipment type for GET /pickup/api/pickup-options ("type" query parameter).
 */
enum PickupOptionsType: string
{
    /** Business parcel and pallet pickup in Norway. */
    case PARCEL = 'PARCEL';

    /** Business parcel and pallet pickup in Sweden and Denmark. */
    case PARCEL_INTERNATIONAL = 'PARCEL_INTERNATIONAL';

    case CARGO = 'CARGO';

    /** Mailbox pickup for C2C platforms (VAS 1073). */
    case MAILBOX = 'MAILBOX';
}
