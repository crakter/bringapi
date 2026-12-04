<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\CustomerInfo;

use Bring\Api\Http\Transport;

/**
 * Customer Info API — https://developer.bring.com/api/customer-info/.
 *
 * Lists the customer numbers the API user may use, with their country and
 * the services each may book.
 */
final class CustomerInfoApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    public function customers(): CustomersResponse
    {
        return $this->transport->send(new CustomersEndpoint());
    }
}
