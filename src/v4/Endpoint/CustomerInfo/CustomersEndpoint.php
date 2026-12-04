<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\CustomerInfo;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/customer-info/customers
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
