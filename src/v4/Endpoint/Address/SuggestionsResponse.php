<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/** Response of GET /api/{country-code}/postal-codes/suggestions (`PostalCodesDto`). */
final class SuggestionsResponse
{
    /**
     * @param list<PostalCodeDetails> $matches
     * @param array<mixed, mixed>     $raw
     */
    public function __construct(
        public readonly array $matches,
        public readonly array $raw,
        public readonly ?Navigation $navigation = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(PostalCodeDetails::listFrom($decoded), $decoded, Navigation::from($decoded));
    }
}
