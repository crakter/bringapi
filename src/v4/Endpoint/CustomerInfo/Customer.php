<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\CustomerInfo;

use Bring\Api\Endpoint\Booking\ResponseValue;

/**
 * One entry of GET /customer-info/customers (DtoCustomerWithProducts).
 */
final class Customer
{
    /**
     * @param list<string> $products service codes / names the customer number may book, e.g. "5800", "PICKUP_PARCEL"
     */
    public function __construct(
        public readonly string $customerNumber,
        public readonly ?string $name,
        public readonly ?string $countryCode,
        public readonly array $products,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): ?self
    {
        $number = ResponseValue::string($a['customerNumber'] ?? null);
        if ($number === null) {
            return null;
        }

        return new self(
            customerNumber: $number,
            name: ResponseValue::string($a['name'] ?? null),
            countryCode: ResponseValue::string($a['countryCode'] ?? null),
            products: ResponseValue::listOfStrings($a['products'] ?? null),
        );
    }

    public function hasProduct(string $product): bool
    {
        return in_array($product, $this->products, true);
    }
}
