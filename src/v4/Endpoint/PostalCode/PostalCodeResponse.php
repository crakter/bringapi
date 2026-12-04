<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PostalCode;

/**
 * Answer of the legacy postal code lookup,
 * e.g. {"postalCodeType":"NORMAL","result":"OSLO","valid":true}.
 *
 * For an unknown postal code Bring answers
 * {"postalCodeType":"UNKNOWN","result":"Ugyldig postnummer","valid":false};
 * the "result" text is then an error message, not a city, so {@see $city}
 * is null and the text is only kept in {@see $raw}.
 *
 * @deprecated Use {@see \Bring\Api\Endpoint\Address\AddressApi::postalCode()}.
 */
final class PostalCodeResponse
{
    public function __construct(
        public readonly bool $valid,
        /** The postal code that was looked up (Bring does not echo it). */
        public readonly ?string $postalCode,
        /** City for a valid postal code, otherwise null. */
        public readonly ?string $city,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /** Bring's legacy type, e.g. "NORMAL", or "UNKNOWN" for invalid codes. */
        public readonly ?string $postalCodeType = null,
    ) {
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @param string|null         $postalCode the postal code that was requested
     */
    public static function fromArray(array $decoded, ?string $postalCode = null): self
    {
        $valid = ($decoded['valid'] ?? false) === true;
        $result = $decoded['result'] ?? null;
        $type = $decoded['postalCodeType'] ?? null;

        return new self(
            valid: $valid,
            postalCode: $postalCode,
            city: $valid && \is_string($result) && $result !== '' ? $result : null,
            raw: $decoded,
            postalCodeType: \is_string($type) ? $type : null,
        );
    }
}
