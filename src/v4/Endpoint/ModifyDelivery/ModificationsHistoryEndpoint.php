<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/modify-delivery/modifications/customer/{customerNumber}
 *
 * @extends AbstractJsonEndpoint<ModificationsHistoryResponse>
 */
final class ModificationsHistoryEndpoint extends AbstractJsonEndpoint
{
    public function __construct(private readonly string $customerNumber)
    {
        RecipientAddress::requireNonEmpty(self::class, ['customerNumber' => $customerNumber]);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return ModifyDeliveryApi::BASE_URL . '/modifications/customer/' . rawurlencode($this->customerNumber);
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): ModificationsHistoryResponse
    {
        return ModificationsHistoryResponse::fromArray($decoded);
    }
}
