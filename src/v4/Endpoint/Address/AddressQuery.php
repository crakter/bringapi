<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Structured address for GET /api/{country-code}/addresses (search) and
 * GET /api/{country-code}/validation.
 *
 * Bring's rules: street and place addresses need $streetOrPlace; street
 * addresses need $streetNumber to validate; postal place addresses need
 * $postalCode or $city (and $city to validate); validation needs
 * $postalCode. Bring reports violations as HTTP 400 (e.g.
 * MISSING_STREET_OR_PLACE).
 */
final class AddressQuery
{
    public function __construct(
        public readonly AddressType $addressType,
        public readonly ?string $streetOrPlace = null,
        public readonly ?int $streetNumber = null,
        /** House letter, e.g. "B". */
        public readonly ?string $letter = null,
        public readonly ?string $postalCode = null,
        public readonly ?string $city = null,
        public readonly ?int $poBoxNumber = null,
        /** PO box facility name, e.g. "Sentrum". */
        public readonly ?string $poBoxFacility = null,
    ) {
    }

    /** @return array<string, string|int> */
    public function toQuery(): array
    {
        return array_filter([
            'street_or_place' => $this->streetOrPlace,
            'address_type' => $this->addressType->queryValue(),
            'po_box_number' => $this->poBoxNumber,
            'po_box_facility' => $this->poBoxFacility,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'street_number' => $this->streetNumber,
            'letter' => $this->letter,
        ], static fn (string|int|null $v): bool => $v !== null && $v !== '');
    }
}
