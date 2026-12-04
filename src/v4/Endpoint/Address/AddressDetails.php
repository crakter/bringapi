<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * One `Address` from the Address API (https://developer.bring.com/api/address/):
 * a street, place, postal place or PO box address. Which fields are set
 * depends on {@see $type}. Coordinates are WGS84; Bring sends them as
 * strings (kept in {@see $raw}).
 */
final class AddressDetails
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        public readonly ?string $addressId,
        public readonly ?string $streetName,
        public readonly ?int $houseNumber,
        public readonly ?string $letter,
        public readonly ?int $poBoxNumber,
        public readonly ?string $poBoxFacility,
        public readonly ?string $place,
        public readonly ?string $postalCode,
        public readonly ?string $city,
        public readonly ?string $county,
        public readonly ?string $municipality,
        public readonly ?string $municipalityNumber,
        /** STREET, PLACE, POSTAL_PLACE or PO_BOX; see {@see addressType()}. */
        public readonly ?string $type,
        public readonly ?float $latitude,
        public readonly ?float $longitude,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $coordinate = Field::object($a, 'coordinate') ?? [];

        return new self(
            addressId: Field::string($a, 'address_id'),
            streetName: Field::string($a, 'street_name'),
            houseNumber: Field::int($a, 'house_number'),
            letter: Field::string($a, 'letter'),
            poBoxNumber: Field::int($a, 'po_box_number'),
            poBoxFacility: Field::string($a, 'po_box_facility'),
            place: Field::string($a, 'place'),
            postalCode: Field::string($a, 'postal_code'),
            city: Field::string($a, 'city'),
            county: Field::string($a, 'county'),
            municipality: Field::string($a, 'municipality'),
            municipalityNumber: Field::string($a, 'municipality_number'),
            type: Field::string($a, 'type'),
            latitude: Field::float($coordinate, 'latitude'),
            longitude: Field::float($coordinate, 'longitude'),
            raw: $a,
        );
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return list<self>
     */
    public static function listFrom(array $decoded, string $key): array
    {
        return array_map(self::fromArray(...), Field::objects($decoded, $key));
    }

    public function addressType(): ?AddressType
    {
        return $this->type === null ? null : AddressType::tryFrom(strtoupper($this->type));
    }
}
