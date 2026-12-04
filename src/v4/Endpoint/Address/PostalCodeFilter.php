<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * Filters of GET /api/{country-code}/postal-codes.
 *
 * Without any filter Bring returns every postal code of the country
 * (only NO, DK, FI and SJ support that) and ignores page and limit.
 */
final class PostalCodeFilter
{
    public function __construct(
        public readonly ?string $postalCode = null,
        public readonly ?string $city = null,
        /** County name, e.g. "Viken". */
        public readonly ?string $county = null,
        /** Municipality name, e.g. "Vestby". */
        public readonly ?string $municipality = null,
        public readonly ?PostalCodeType $postalCodeType = null,
        public readonly ?int $page = null,
        public readonly ?int $limit = null,
    ) {
        if ($postalCodeType === PostalCodeType::UNKNOWN) {
            throw new InvalidArgumentException('PostalCodeFilter: UNKNOWN is not a valid postal_code_type filter.');
        }
    }

    /** @return array<string, string|int> */
    public function toQuery(): array
    {
        return array_filter([
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'county' => $this->county,
            'municipality' => $this->municipality,
            'postal_code_type' => $this->postalCodeType?->value,
            'page' => $this->page,
            'limit' => $this->limit,
        ], static fn (string|int|null $v): bool => $v !== null && $v !== '');
    }
}
