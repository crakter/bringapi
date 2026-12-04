<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * customsInformation.natureOfCargo.type: the purpose of the transaction.
 */
enum NatureOfCargo: string
{
    case SALE_OF_GOODS = 'SALE_OF_GOODS';
    case RETURNED_GOODS = 'RETURNED_GOODS';
    case GIFT = 'GIFT';
    case COMMERCIAL_SAMPLE = 'COMMERCIAL_SAMPLE';
    case DOCUMENTS = 'DOCUMENTS';

    /** Requires a natureOfCargo detail text. */
    case OTHER = 'OTHER';
}
