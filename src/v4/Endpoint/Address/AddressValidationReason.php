<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Why an address did not validate (`AddressValidationError`), e.g.
 * STREET_NAME_DOES_NOT_EXIST, HOUSE_NUMBER_DOES_NOT_EXIST,
 * HOUSE_LETTER_DOES_NOT_EXIST, PLACE_DOES_NOT_EXIST, INCORRECT_CITY,
 * INCORRECT_POSTAL_CODE, PO_BOX_NUMBER_DOES_NOT_EXIST,
 * PO_BOX_FACILITY_DOES_NOT_EXIST or ADDRESS_NOT_FOUND.
 */
final class AddressValidationReason
{
    public function __construct(
        public readonly ?string $code,
        public readonly ?string $description,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(Field::string($a, 'code'), Field::string($a, 'description'));
    }
}
