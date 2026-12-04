<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/**
 * `Addresses`: the answer of GET /api/{country-code}/addresses and
 * GET /api/{country-code}/addresses/suggestions.
 */
final class AddressListResponse
{
    /**
     * @param list<AddressDetails> $addresses
     * @param array<mixed, mixed>  $raw
     */
    public function __construct(
        public readonly array $addresses,
        public readonly ?Navigation $navigation,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(AddressDetails::listFrom($decoded, 'addresses'), Navigation::from($decoded), $decoded);
    }
}
