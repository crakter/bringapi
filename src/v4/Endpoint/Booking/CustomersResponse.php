<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\CustomerInfo\Customer;

/**
 * @deprecated since 4.x, use {@see \Bring\Api\Endpoint\CustomerInfo\CustomersResponse}
 */
final class CustomersResponse
{
    /**
     * @param list<array{customerNumber: string, name: string, countryCode: ?string, products: list<string>}> $customers
     * @param array<mixed, mixed>                                                                              $raw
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
                $out[] = [
                    'customerNumber' => $customer->customerNumber,
                    'name' => $customer->name ?? '',
                    'countryCode' => $customer->countryCode,
                    'products' => $customer->products,
                ];
            }
        }

        return new self($out, $decoded);
    }
}
