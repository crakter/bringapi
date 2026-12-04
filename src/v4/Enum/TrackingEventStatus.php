<?php

declare(strict_types=1);

namespace Bring\Api\Enum;

/**
 * Event statuses the Tracking API returns in `eventSet[].status`, as
 * listed under "Events" on https://developer.bring.com/api/tracking/.
 *
 * Bring may add statuses; {@see fromApi()} maps anything it does not know
 * to {@see self::UNKNOWN}, so read the raw string as well when it matters.
 */
enum TrackingEventStatus: string
{
    /** Attempted delivered at the door; tried again or sent to the closest pickup point. */
    case ATTEMPTED_DELIVERY = 'ATTEMPTED_DELIVERY';
    /** In customs clearance. */
    case CUSTOMS = 'CUSTOMS';
    /** Collected at the pickup address. */
    case COLLECTED = 'COLLECTED';
    /** Delivered. */
    case DELIVERED = 'DELIVERED';
    /** Returned to the sender. */
    case DELIVERED_SENDER = 'DELIVERED_SENDER';
    /** Home delivery cancelled by the customer. */
    case DELIVERY_CANCELLED = 'DELIVERY_CANCELLED';
    /** Home delivery date changed by the customer. */
    case DELIVERY_CHANGED = 'DELIVERY_CHANGED';
    /** Home delivery ordered. */
    case DELIVERY_ORDERED = 'DELIVERY_ORDERED';
    /** Deviation in production; delay is likely. */
    case DEVIATION = 'DEVIATION';
    /** Handed in to Bring. */
    case HANDED_IN = 'HANDED_IN';
    /** Sent from the origin country or arrived in the destination country. */
    case INTERNATIONAL = 'INTERNATIONAL';
    /** In transit. */
    case IN_TRANSIT = 'IN_TRANSIT';
    /** A notification (sms, push and/or mail) was sent, e.g. a pickup notice. */
    case NOTIFICATION_SENT = 'NOTIFICATION_SENT';
    /** Bring received the EDI message for the package. */
    case PRE_NOTIFIED = 'PRE_NOTIFIED';
    /** Arrived at the pickup point. */
    case READY_FOR_PICKUP = 'READY_FOR_PICKUP';
    /** On its way back to the sender. */
    case RETURN = 'RETURN';
    /** Loaded for delivery to the recipient. */
    case TRANSPORT_TO_RECIPIENT = 'TRANSPORT_TO_RECIPIENT';
    /** Registered at or arrived at an inbound/outbound storage terminal. */
    case TERMINAL = 'TERMINAL';
    /** Unknown or undefined event. */
    case UNKNOWN = 'UNKNOWN';

    /** Maps Bring's status string to a case; unknown or missing values give {@see self::UNKNOWN}. */
    public static function fromApi(?string $status): self
    {
        if ($status === null) {
            return self::UNKNOWN;
        }

        return self::tryFrom(strtoupper(trim($status))) ?? self::UNKNOWN;
    }
}
