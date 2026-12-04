<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/modify-delivery/modifications/changeAddress/price/{shipmentNumber}/{newPostalCode}
 *
 * @extends AbstractJsonEndpoint<ChangeAddressPriceResponse>
 */
final class ChangeAddressPriceEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly string $shipmentNumber,
        private readonly string $newPostalCode,
    ) {
        RecipientAddress::requireNonEmpty(self::class, ['shipmentNumber' => $shipmentNumber, 'newPostalCode' => $newPostalCode]);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return sprintf(
            '%s/modifications/changeAddress/price/%s/%s',
            ModifyDeliveryApi::BASE_URL,
            rawurlencode($this->shipmentNumber),
            rawurlencode($this->newPostalCode),
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): ChangeAddressPriceResponse
    {
        return ChangeAddressPriceResponse::fromArray($decoded);
    }
}
