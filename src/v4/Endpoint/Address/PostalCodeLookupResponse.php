<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * Response of GET /api/{country-code}/postal-codes/{postal-code}
 * (`PostalCodeDtoList`: `{"postal_codes": [...]}`).
 *
 * A postal code may map to several cities, so the full answer is in
 * {@see $postalCodes}. The flat properties mirror the first entry, for
 * the common one-city case; they are empty/null when nothing matched.
 */
final class PostalCodeLookupResponse
{
    /**
     * @param array<mixed, mixed>     $raw
     * @param list<PostalCodeDetails> $postalCodes
     */
    public function __construct(
        public readonly string $postalCode,
        public readonly string $city,
        public readonly ?string $municipality,
        public readonly ?string $county,
        public readonly ?string $postalCodeType,
        public readonly array $raw,
        public readonly array $postalCodes = [],
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $postalCodes = PostalCodeDetails::listFrom($decoded);
        $first = $postalCodes[0] ?? null;

        return new self(
            postalCode: $first->postalCode ?? '',
            city: $first->city ?? '',
            municipality: $first?->municipality,
            county: $first?->county,
            postalCodeType: $first?->postalCodeType,
            raw: $decoded,
            postalCodes: $postalCodes,
        );
    }

    /** The first (usually only) entry, or null when the list is empty. */
    public function first(): ?PostalCodeDetails
    {
        return $this->postalCodes[0] ?? null;
    }

    /**
     * Every city the postal code is used for, in response order.
     *
     * @return list<string>
     */
    public function cities(): array
    {
        return array_values(array_unique(array_map(
            static fn (PostalCodeDetails $p): string => $p->city,
            $this->postalCodes,
        )));
    }
}
