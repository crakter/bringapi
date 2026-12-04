<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Reply of GET /modify-delivery/modifications/fetchChangeAddressData/{shipmentNumber}:
 * {"addressLine1", "addressLine2", "city", "country", "countryCode",
 * "postalCode", "recipientName"}, all optional strings.
 */
final class CurrentRecipientAddress
{
    public function __construct(
        public readonly ?string $addressLine1,
        public readonly ?string $addressLine2,
        public readonly ?string $city,
        public readonly ?string $country,
        public readonly ?string $countryCode,
        public readonly ?string $postalCode,
        public readonly ?string $recipientName,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            addressLine1: Json::string($decoded['addressLine1'] ?? null),
            addressLine2: Json::string($decoded['addressLine2'] ?? null),
            city: Json::string($decoded['city'] ?? null),
            country: Json::string($decoded['country'] ?? null),
            countryCode: Json::string($decoded['countryCode'] ?? null),
            postalCode: Json::string($decoded['postalCode'] ?? null),
            recipientName: Json::string($decoded['recipientName'] ?? null),
            raw: $decoded,
        );
    }

    /**
     * The "oldAddress" of a change-address request.
     *
     * @throws \Bring\Api\Exception\InvalidArgumentException when a field Bring requires is missing
     */
    public function toRecipientAddress(): RecipientAddress
    {
        return new RecipientAddress(
            addressLine1: $this->addressLine1 ?? '',
            postalCode: $this->postalCode ?? '',
            city: $this->city ?? '',
            countryCode: $this->countryCode ?? '',
            addressLine2: $this->addressLine2 === '' ? null : $this->addressLine2,
        );
    }
}
