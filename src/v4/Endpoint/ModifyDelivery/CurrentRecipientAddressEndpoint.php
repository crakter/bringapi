<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/modify-delivery/modifications/fetchChangeAddressData/{shipmentNumber}
 *
 * @extends AbstractJsonEndpoint<CurrentRecipientAddress>
 */
final class CurrentRecipientAddressEndpoint extends AbstractJsonEndpoint
{
    public function __construct(private readonly string $shipmentNumber)
    {
        RecipientAddress::requireNonEmpty(self::class, ['shipmentNumber' => $shipmentNumber]);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return ModifyDeliveryApi::BASE_URL . '/modifications/fetchChangeAddressData/' . rawurlencode($this->shipmentNumber);
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): CurrentRecipientAddress
    {
        return CurrentRecipientAddress::fromArray($decoded);
    }
}
