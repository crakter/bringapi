<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\ModifyDelivery;

use Bring\Api\Enum\Country;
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

    /**
     * Which modifications Bring allows on the shipment, and why the others
     * are not (GET /modify-delivery/allowed-modification).
     *
     * @param string|null $language passed through as Bring's "language" query parameter
     */
    public function allowedModifications(string $shipmentNumber, ?string $language = null): AllowedModificationsResponse
    {
        return $this->transport->send(new AllowedModificationsEndpoint($shipmentNumber, $language));
    }

    /**
     * What changing the address costs (GET /modify-delivery/modifications/changeAddress/price/...).
     * Bring currently charges a fixed amount. Feed the reply to
     * {@see ChangeAddressRequest::withPrice()}.
     */
    public function changeAddressPrice(string $shipmentNumber, string $newPostalCode): ChangeAddressPriceResponse
    {
        return $this->transport->send(new ChangeAddressPriceEndpoint($shipmentNumber, $newPostalCode));
    }

    /**
     * The recipient address currently on the shipment
     * (GET /modify-delivery/modifications/fetchChangeAddressData/{shipmentNumber}).
     * {@see CurrentRecipientAddress::toRecipientAddress()} turns it into the
     * oldAddress of a change-address request.
     */
    public function currentRecipientAddress(string $shipmentNumber): CurrentRecipientAddress
    {
        return $this->transport->send(new CurrentRecipientAddressEndpoint($shipmentNumber));
    }

    /**
     * City of a postal code, or null when Bring returns none
     * (GET /modify-delivery/modifications/city?pnr=&country=).
     */
    public function city(string $postalCode, Country|string $country): ?string
    {
        return $this->transport->send(new CityEndpoint($postalCode, $country));
    }

    /**
     * Shipments of the customer on which cash on delivery, stop delivery or
     * change address have been done (GET /modify-delivery/modifications/customer/{customerNumber}).
     */
    public function modificationsHistory(string $customerNumber): ModificationsHistoryResponse
    {
        return $this->transport->send(new ModificationsHistoryEndpoint($customerNumber));
    }

    /**
     * The recipient's current phone number and email
     * (GET /modify-delivery/modifications/fetchUpdateContactData/{shipmentNumber}).
     */
    public function contactData(string $shipmentNumber): ContactDataResponse
    {
        return $this->transport->send(new ContactDataEndpoint($shipmentNumber));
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

    /** Changes the cash-on-delivery amount (POST /modify-delivery/modifications/cod; Norway only). */
    public function changeCashOnDelivery(ChangeCodRequest $request): ModifyDeliveryResponse
    {
        return $this->transport->send(new ChangeCodEndpoint($request));
    }
}
