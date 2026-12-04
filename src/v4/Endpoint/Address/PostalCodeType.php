<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Postal code type, as returned in `postal_code_type` and accepted by the
 * `postal_code_type` filter of GET /api/{country-code}/postal-codes (the
 * filter does not take UNKNOWN). Replaces the deprecated `po_box` and
 * `special` flags.
 */
enum PostalCodeType: string
{
    /** The postal code is used for street addresses. */
    case STREET_ADDRESSES = 'STREET_ADDRESSES';
    /** The postal code is used for PO boxes. */
    case PO_BOX = 'PO_BOX';
    /** The postal code is used for both street addresses and PO boxes. */
    case COMBINED = 'COMBINED';
    /** The postal code is used for special services. */
    case SPECIAL_SERVICE = 'SPECIAL_SERVICE';
    /** The type is unspecified or not recognised (responses only). */
    case UNKNOWN = 'UNKNOWN';
}
