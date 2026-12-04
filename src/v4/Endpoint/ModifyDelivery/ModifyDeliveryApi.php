<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Http\Transport;

/**
 * Modify Delivery API — https://developer.bring.com/api/modify-delivery/.
 *
 * Bring serves Norway, Sweden and Denmark for this API. Operations launched
 * incrementally (contact-detail updates added January 2025). Every endpoint
 * lives under https://www.mybring.com/modify-delivery/ (Bring documents the
 * base URL as http://www.mybring.com; the library always uses https).
 *
 * Bring has no test mode for this API: X-Bring-Test-Indicator is only
 * honoured by Booking, so it is never sent here. Every call acts on the
 * real shipment, even when the client is in test mode.
 */
final class ModifyDeliveryApi
{
    public const BASE_URL = 'https://www.mybring.com/modify-delivery';

    public function __construct(private readonly Transport $transport)
    {
    }

    public function stopShipment(StopShipmentRequest $request): ModifyDeliveryResponse
    {
        return $this->transport->send(new StopShipmentEndpoint($request));
    }

    public function changeAddress(ChangeAddressRequest $request): ModifyDeliveryResponse
    {
        return $this->transport->send(new ChangeAddressEndpoint($request));
    }

    public function updateContactDetails(UpdateContactRequest $request): ModifyDeliveryResponse
    {
        return $this->transport->send(new UpdateContactEndpoint($request));
    }
}
