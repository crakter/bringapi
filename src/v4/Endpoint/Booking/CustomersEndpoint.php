<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/customer-info/customers
 *
 * Bring moved the customer list from the Booking API
 * (/booking/api/customers.json, no longer documented) to the Customer
 * Info API; this legacy endpoint now calls the new URL.
 *
 * @deprecated since 4.x, use {@see \Bring\Api\Endpoint\CustomerInfo\CustomersEndpoint}
 *
 * @extends AbstractJsonEndpoint<CustomersResponse>
 */
final class CustomersEndpoint extends AbstractJsonEndpoint
{
    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/customer-info/customers';
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): CustomersResponse
    {
        return CustomersResponse::fromArray($decoded);
    }
}
