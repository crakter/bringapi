<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint;

/**
 * Marks an endpoint that honours Bring's X-Bring-Test-Indicator header.
 *
 * Bring documents the test indicator for the Booking and Pickup APIs only
 * (https://developer.bring.com/api/testing/). Other APIs ignore it, so a
 * "test" call to e.g. Modify Delivery would act on the real shipment.
 * {@see \Bring\Api\ApiClient::withTestMode()} therefore only adds the
 * header to endpoints that implement this interface.
 */
interface SupportsTestMode
{
}
