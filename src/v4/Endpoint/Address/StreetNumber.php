<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/** One `StreetNumber` of a street: house number, letter and the address id. */
final class StreetNumber
{
    public function __construct(
        public readonly ?int $number,
        public readonly ?string $letter,
        /** Number and letter combined, e.g. "1A". */
        public readonly ?string $formattedNumber,
        public readonly ?string $addressId,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            number: Field::int($a, 'number'),
            letter: Field::string($a, 'letter'),
            formattedNumber: Field::string($a, 'formatted_number'),
            addressId: Field::string($a, 'address_id'),
        );
    }
}
