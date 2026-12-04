<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * Why Bring could not answer for a service (`ErrorType`), e.g. code
 * NOT_FOUND with errorCode CUSTOMER_NOT_FOUND.
 *
 * The Shipping Guide reports these per service with HTTP 200; the other
 * services of the request may still have been answered.
 */
final class ProductError
{
    public function __construct(
        public readonly string $code,
        public readonly ?string $errorCode,
        public readonly string $description,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            code: Field::string($a['code'] ?? null) ?? '',
            errorCode: Field::string($a['errorCode'] ?? null),
            description: Field::string($a['description'] ?? null) ?? '',
        );
    }
}
