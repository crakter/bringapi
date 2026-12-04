<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Query of GET https://api.bring.com/pickup/api/pickup-options.
 */
final class PickupOptionsRequest
{
    /**
     * @param int|null    $numberOfAlternativePickupDates number of additional pickup dates to return
     * @param string|null $customerNumber                 enables price in the response
     */
    public function __construct(
        public readonly PickupOptionsType $type,
        public readonly Country $countryCode,
        public readonly \DateTimeInterface $shippingDate,
        public readonly string $postalCode,
        public readonly ?int $numberOfAlternativePickupDates = null,
        public readonly ?string $customerNumber = null,
    ) {
        if ($postalCode === '') {
            throw new InvalidArgumentException('PickupOptionsRequest: postalCode must not be empty.');
        }
        if ($numberOfAlternativePickupDates !== null && $numberOfAlternativePickupDates < 0) {
            throw new InvalidArgumentException('PickupOptionsRequest: numberOfAlternativePickupDates must be >= 0.');
        }
    }

    /** @return array<string, string|int> */
    public function toQuery(): array
    {
        $q = [
            'type' => $this->type->value,
            'countryCode' => $this->countryCode->value,
            'shippingDate' => $this->shippingDate->format('Y-m-d'),
            'postalCode' => $this->postalCode,
        ];
        if ($this->numberOfAlternativePickupDates !== null) {
            $q['numberOfAlternativePickupDates'] = $this->numberOfAlternativePickupDates;
        }
        if ($this->customerNumber !== null) {
            $q['customerNumber'] = $this->customerNumber;
        }

        return $q;
    }
}
