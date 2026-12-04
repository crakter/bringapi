<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/** Response of GET /api/{country-code}/postal-codes (`PostalCodesDto`). */
final class PostalCodeListResponse
{
    /**
     * @param list<PostalCodeDetails> $postalCodes
     * @param array<mixed, mixed>     $raw
     */
    public function __construct(
        public readonly array $postalCodes,
        public readonly ?Navigation $navigation,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(PostalCodeDetails::listFrom($decoded), Navigation::from($decoded), $decoded);
    }
}
