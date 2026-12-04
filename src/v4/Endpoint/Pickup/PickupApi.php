<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Http\Transport;

/**
 * Pickup API — https://developer.bring.com/api/pickup/.
 *
 * Base URL https://api.bring.com/pickup. Only {@see create()} honours the
 * X-Bring-Test-Indicator header; modify/cancel always act on the real
 * pickup and are only available for C2C mailbox pickups in Norway.
 */
final class PickupApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /** Order an ad hoc pickup at a business address (POST /api/create). */
    public function create(PickupOrderRequest $request): PickupOrderResponse
    {
        return $this->transport->send(new CreatePickupEndpoint($request));
    }

    /** Move a mailbox pickup to another date (PUT /api/modify/{shipmentnumber}). */
    public function modify(string $shipmentNumber, \DateTimeInterface $date): PickupStatusResponse
    {
        return $this->transport->send(new ModifyPickupEndpoint($shipmentNumber, $date));
    }

    /** Cancel a mailbox pickup (DELETE /api/cancel/{shipmentnumber}). */
    public function cancel(string $shipmentNumber): PickupStatusResponse
    {
        return $this->transport->send(new CancelPickupEndpoint($shipmentNumber));
    }

    /** Available pickup dates/windows, with price when a customer number is given. */
    public function options(PickupOptionsRequest $request): PickupOptionsResponse
    {
        return $this->transport->send(new PickupOptionsEndpoint($request));
    }
}
