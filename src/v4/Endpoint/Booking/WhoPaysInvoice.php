<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * product.whoPaysInvoice: which party pays the invoice for the booking.
 */
enum WhoPaysInvoice: string
{
    case SENDER = 'sender';
    case RECIPIENT = 'recipient';
    case THIRD_PARTY = 'thirdParty';
}
