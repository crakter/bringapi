<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * Why part of the answer for a service is missing (`WarningType`), e.g.
 * NO_PRICE_INFORMATION or ADDITIONAL_SERVICE_NOT_APPLICABLE.
 */
final class ProductWarning
{
    public function __construct(
        public readonly string $code,
        public readonly string $description,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            code: Field::string($a['code'] ?? null) ?? '',
            description: Field::string($a['description'] ?? null) ?? '',
        );
    }
}
