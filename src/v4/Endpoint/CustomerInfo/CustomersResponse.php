<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\CustomerInfo;

use Bring\Api\Endpoint\Booking\ResponseValue;

/**
 * Response of GET https://api.bring.com/customer-info/customers
 * (DtoCustomerToProductMapping): {"customers": [...]}.
 */
final class CustomersResponse
{
    /**
     * @param list<Customer>      $customers
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly array $customers,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $out = [];
        foreach (ResponseValue::listOfMaps($decoded['customers'] ?? null) as $c) {
            $customer = Customer::fromArray($c);
            if ($customer !== null) {
                $out[] = $customer;
            }
        }

        return new self($out, $decoded);
    }
}
