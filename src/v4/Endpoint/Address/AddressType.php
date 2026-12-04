<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Address type. Responses carry the upper-case value in `type`; the
 * `address_type` query parameter takes it in lower case
 * ({@see queryValue()}).
 */
enum AddressType: string
{
    case STREET = 'STREET';
    case PLACE = 'PLACE';
    case POSTAL_PLACE = 'POSTAL_PLACE';
    case PO_BOX = 'PO_BOX';

    /** The spelling the `address_type` query parameter expects, e.g. "postal_place". */
    public function queryValue(): string
    {
        return strtolower($this->value);
    }
}
