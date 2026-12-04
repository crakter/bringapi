<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Http\Transport;

/**
 * Booking API — https://developer.bring.com/api/booking/.
 */
final class BookingApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Book one consignment (POST /booking/api/create). Pass {@see BookingRequest::asTest()} (or
     * {@see \Bring\Api\ApiClient::withTestMode()} on the facade) to set
     * X-Bring-Test-Indicator so Bring does not actually generate labels.
     */
    public function book(BookingRequest $request): BookingResponse
    {
        return $this->transport->send(new BookEndpoint($request));
    }

    /**
     * @deprecated since 4.x, use {@see \Bring\Api\Endpoint\Pickup\PickupApi::create()}.
     *             Pickups now live in Bring's separate Pickup API; this sends
     *             the request there (POST https://api.bring.com/pickup/api/create).
     */
    public function pickup(PickupRequest $request): PickupResponse
    {
        return $this->transport->send(new PickupEndpoint($request));
    }

    /**
     * @deprecated since 4.x, use {@see \Bring\Api\Endpoint\CustomerInfo\CustomerInfoApi::customers()}.
     *             The list moved to Bring's Customer Info API; this calls
     *             GET https://api.bring.com/customer-info/customers.
     */
    public function customers(): CustomersResponse
    {
        return $this->transport->send(new CustomersEndpoint());
    }

    /** Every error code the Booking API can return, with its message (GET /booking/api/errors). */
    public function errorTypes(): ErrorTypesResponse
    {
        return $this->transport->send(new ErrorTypesEndpoint());
    }
}
