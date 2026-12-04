<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * One `PostalCodeDto` from the Postal Code API
 * (https://developer.bring.com/api/postal-code/).
 *
 * Coordinates are WGS84. Bring sends them as strings; they are exposed as
 * floats here (the original strings stay in {@see $raw}).
 */
final class PostalCodeDetails
{
    /**
     * @param list<string>        $postalCodeVariations Dutch postal codes only
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly string $postalCode,
        public readonly string $city,
        public readonly ?string $municipalityId,
        public readonly ?string $municipality,
        public readonly ?string $county,
        /** One of {@see PostalCodeType}'s values; see {@see type()}. */
        public readonly ?string $postalCodeType,
        /**
         * PO box location for PO_BOX / COMBINED postal codes, otherwise the
         * centre of the postal code area.
         */
        public readonly ?float $latitude,
        public readonly ?float $longitude,
        /** Centre of the postal code area; null for PO_BOX postal codes. */
        public readonly ?float $streetAddressLatitude,
        public readonly ?float $streetAddressLongitude,
        public readonly array $postalCodeVariations,
        /** @deprecated Bring deprecated `po_box`; use {@see $postalCodeType}. */
        public readonly ?bool $poBox,
        /** @deprecated Bring deprecated `special`; use {@see $postalCodeType}. */
        public readonly ?bool $special,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            postalCode: Field::string($a, 'postal_code') ?? '',
            city: Field::string($a, 'city') ?? '',
            municipalityId: Field::string($a, 'municipalityId'),
            municipality: Field::string($a, 'municipality'),
            county: Field::string($a, 'county'),
            postalCodeType: Field::string($a, 'postal_code_type'),
            latitude: Field::float($a, 'latitude'),
            longitude: Field::float($a, 'longitude'),
            streetAddressLatitude: Field::float($a, 'street_address_latitude'),
            streetAddressLongitude: Field::float($a, 'street_address_longitude'),
            postalCodeVariations: Field::strings($a, 'postal_code_variations'),
            poBox: Field::bool($a, 'po_box'),
            special: Field::bool($a, 'special'),
            raw: $a,
        );
    }

    /** {@see $postalCodeType} as an enum; null when absent or not a documented value. */
    public function type(): ?PostalCodeType
    {
        return $this->postalCodeType === null ? null : PostalCodeType::tryFrom($this->postalCodeType);
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return list<self>
     */
    public static function listFrom(array $decoded): array
    {
        return array_map(self::fromArray(...), Field::objects($decoded, 'postal_codes'));
    }
}
