<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Reply of GET /modify-delivery/modifications/fetchUpdateContactData/{shipmentNumber}:
 * the recipient's current contact details.
 *
 * Bring's schema (it publishes no example): recipientCountryCode,
 * recipientEmailAddress, recipientMobileNumber and the required resultType
 * (SUCCESS, ERROR, NOT_FOUND or BAD_REQUEST). A shipment unknown to
 * Tracking is answered with HTTP 503 and thrown as BringApiException.
 */
final class ContactDataResponse
{
    public function __construct(
        public readonly ?string $recipientCountryCode,
        public readonly ?string $recipientEmailAddress,
        public readonly ?string $recipientMobileNumber,
        public readonly ?string $resultType,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            recipientCountryCode: Json::string($decoded['recipientCountryCode'] ?? null),
            recipientEmailAddress: Json::string($decoded['recipientEmailAddress'] ?? null),
            recipientMobileNumber: Json::string($decoded['recipientMobileNumber'] ?? null),
            resultType: Json::string($decoded['resultType'] ?? null),
            raw: $decoded,
        );
    }

    public function isSuccess(): bool
    {
        return $this->resultType === 'SUCCESS';
    }
}
