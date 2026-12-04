<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

/** Pickup point capabilities (`capabilities` in responses and as a search filter). */
enum Capability: string
{
    /** Delivery of registered letters. */
    case REGISTERED_MAIL_DROP_OFF = 'REGISTERED_MAIL_DROP_OFF';
    /** Parcel machine. */
    case PARCEL_LOCKER = 'PARCEL_LOCKER';
    /** Payment options. */
    case PAYMENT_SOLUTION = 'PAYMENT_SOLUTION';
    /** Location accessible for wheelchair users. */
    case ACCESSIBLE_FOR_WHEELCHAIR = 'ACCESSIBLE_FOR_WHEELCHAIR';
    /** Pickup point is located indoors. */
    case LOCATED_INDOORS = 'LOCATED_INDOORS';
    /** Pickup point is located outdoors. */
    case LOCATED_OUTDOORS = 'LOCATED_OUTDOORS';
    /** Not wheelchair accessible. */
    case NOT_ACCESSIBLE_FOR_WHEELCHAIR = 'NOT_ACCESSIBLE_FOR_WHEELCHAIR';
    /** Parcel drop-off with label. */
    case DROP_OFF_WITH_LABEL = 'DROP_OFF_WITH_LABEL';
    /** Return parcels with label. */
    case RETURN_WITH_LABEL = 'RETURN_WITH_LABEL';
    /** Accepts limited quantity (LQ) dangerous goods. Finland only. */
    case LQ = 'LQ';
    /** Parcel locker with pin pad. */
    case PIN_PAD = 'PIN_PAD';
    case CAPACITY_RISK = 'CAPACITY_RISK';
}
