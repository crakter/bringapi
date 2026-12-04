<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;

/**
 * PUT https://api.bring.com/pickup/api/modify/{shipmentnumber}
 *
 * Moves a mailbox pickup (C2C parcels 3622, 5900, 5901, 5902 with VAS 1073
 * in Norway) to a new date. Body: {"date": "yyyy-MM-dd"}.
 *
 * @extends AbstractJsonEndpoint<PickupStatusResponse>
 */
final class ModifyPickupEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly string $shipmentNumber,
        private readonly \DateTimeInterface $date,
    ) {
        if ($shipmentNumber === '') {
            throw new InvalidArgumentException('ModifyPickupEndpoint: shipmentNumber must not be empty.');
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::PUT;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/pickup/api/modify/' . rawurlencode($this->shipmentNumber);
    }

    /** @return array{date: string} */
    #[\Override]
    protected function jsonBody(): array
    {
        return ['date' => $this->date->format('Y-m-d')];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupStatusResponse
    {
        return PickupStatusResponse::fromArray($decoded);
    }
}
