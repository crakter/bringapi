<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /modify-delivery/modifications/stop: {"shipmentNumber": "..."}.
 *
 * Stops the shipment and sends it back to the sender. Bring documents no
 * other field.
 */
final class StopShipmentRequest
{
    public function __construct(
        public readonly string $shipmentNumber,
    ) {
        if ($shipmentNumber === '') {
            throw new InvalidArgumentException('StopShipmentRequest: shipmentNumber must not be empty.');
        }
    }

    /** @return array{shipmentNumber: string} */
    public function toArray(): array
    {
        return ['shipmentNumber' => $this->shipmentNumber];
    }
}
