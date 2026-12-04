<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * `StreetOrPlace`: a street (id is a street id such as "NO-0301-11704";
 * use {@see AddressApi::streetNumbers()} to get to an address) or a place
 * (id is an address id).
 */
final class StreetOrPlace
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        public readonly ?string $id,
        public readonly ?string $name,
        public readonly ?string $postalCode,
        public readonly ?string $city,
        public readonly ?string $county,
        /** STREET or PLACE; see {@see addressType()}. */
        public readonly ?string $type,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            id: Field::string($a, 'id'),
            name: Field::string($a, 'name'),
            postalCode: Field::string($a, 'postal_code'),
            city: Field::string($a, 'city'),
            county: Field::string($a, 'county'),
            type: Field::string($a, 'type'),
            raw: $a,
        );
    }

    public function addressType(): ?AddressType
    {
        return $this->type === null ? null : AddressType::tryFrom(strtoupper($this->type));
    }
}
