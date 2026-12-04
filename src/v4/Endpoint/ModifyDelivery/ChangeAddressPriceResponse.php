<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

/**
 * Reply of GET /modify-delivery/modifications/changeAddress/price/{shipmentNumber}/{newPostalCode}:
 * {"currencyCode": "DKK", "price": "206.25", "requestType": "CHANGE_ADDRESS"}.
 *
 * Bring sends the price as a string; it is kept verbatim in $price and
 * parsed in {@see amount()}.
 */
final class ChangeAddressPriceResponse
{
    public function __construct(
        public readonly ?string $currencyCode,
        public readonly ?string $price,
        public readonly ?string $requestType,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            currencyCode: Json::string($decoded['currencyCode'] ?? null),
            price: Json::string($decoded['price'] ?? null),
            requestType: Json::string($decoded['requestType'] ?? null),
            raw: $decoded,
        );
    }

    /** The price as a number; null when Bring sent none or a non-numeric value. */
    public function amount(): ?float
    {
        return $this->price !== null && is_numeric($this->price) ? (float) $this->price : null;
    }
}
