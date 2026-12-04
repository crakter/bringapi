<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/** `StreetNumbers`: the answer of GET /api/{country-code}/streets/{id}/numbers. */
final class StreetNumbersResponse
{
    /**
     * @param list<StreetNumber>  $streetNumbers
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly ?string $streetName,
        public readonly array $streetNumbers,
        public readonly ?Navigation $navigation,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            Field::string($decoded, 'street_name'),
            array_map(StreetNumber::fromArray(...), Field::objects($decoded, 'street_numbers')),
            Navigation::from($decoded),
            $decoded,
        );
    }
}
