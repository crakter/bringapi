<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

/**
 * Reply of POST /api/v1/packaginglist.
 *
 * Bring answers {"responsePropertiesType": {...}, "statusType": "OK"|"FAILED"}.
 * A FAILED reply can arrive with HTTP 200, so check $accepted (or
 * $errorCode) rather than relying on an exception; it then carries
 * responsePropertiesType.errorType {description, errorCodeType}.
 */
final class PackagingListResponse
{
    public function __construct(
        /** True only when statusType is "OK". */
        public readonly bool $accepted,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /** "OK" or "FAILED"; null when Bring sent no statusType. */
        public readonly ?string $statusType = null,
        /** responsePropertiesType.errorType.errorCodeType, e.g. "PO_INPUT_001" */
        public readonly ?string $errorCode = null,
        /** responsePropertiesType.errorType.description, e.g. "Must provide valid customer ID" */
        public readonly ?string $errorDescription = null,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $statusType = Json::string($decoded['statusType'] ?? null);
        $error = Json::object(Json::object($decoded['responsePropertiesType'] ?? null)['errorType'] ?? null);

        return new self(
            accepted: $statusType === 'OK',
            raw: $decoded,
            statusType: $statusType,
            errorCode: Json::string($error['errorCodeType'] ?? null),
            errorDescription: Json::string($error['description'] ?? null),
        );
    }
}
