<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;

/**
 * DELETE https://api.bring.com/pickup/api/cancel/{shipmentnumber}
 *
 * Cancels a mailbox pickup (C2C parcels 3622, 5900, 5901, 5902 with VAS
 * 1073 in Norway).
 *
 * @extends AbstractJsonEndpoint<PickupStatusResponse>
 */
final class CancelPickupEndpoint extends AbstractJsonEndpoint
{
    public function __construct(private readonly string $shipmentNumber)
    {
        if ($shipmentNumber === '') {
            throw new InvalidArgumentException('CancelPickupEndpoint: shipmentNumber must not be empty.');
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::DELETE;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/pickup/api/cancel/' . rawurlencode($this->shipmentNumber);
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupStatusResponse
    {
        return PickupStatusResponse::fromArray($decoded);
    }
}
