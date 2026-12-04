<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST https://api.bring.com/pickup/api/create
 * (PickupOrderApiRequestDto): order an ad hoc pickup at a business address.
 *
 * <code>
 * new PickupOrderRequest(
 *     service: PickupService::PARCEL,
 *     countryCode: Country::NO,
 *     customerNumber: '5',
 *     companyName: 'Norsk Bedrift AS',
 *     pickupAddress: new PickupAddress('Testsvingen 12', '0263', 'OSLO', 'post@example.com', '+4712345678'),
 *     pickupDate: new DateTimeImmutable('tomorrow'),
 *     pickupDetails: new PickupDetails(packages: new PickupPackages(count: 2, weightInGrams: 1000)),
 * );
 * </code>
 */
final class PickupOrderRequest
{
    /**
     * @param \DateTimeInterface $pickupDate    only the date is sent (yyyy-MM-dd)
     * @param string|null        $pickupTimeZone IANA zone, e.g. "Europe/Oslo"
     * @param bool               $testIndicator  sends X-Bring-Test-Indicator (Bring no longer reads a body flag)
     */
    public function __construct(
        public readonly PickupService $service,
        public readonly Country $countryCode,
        public readonly string $customerNumber,
        public readonly string $companyName,
        public readonly PickupAddress $pickupAddress,
        public readonly \DateTimeInterface $pickupDate,
        public readonly ?PickupDetails $pickupDetails = null,
        public readonly ?string $pickupTimeZone = null,
        public readonly bool $testIndicator = false,
    ) {
        if ($customerNumber === '') {
            throw new InvalidArgumentException('PickupOrderRequest: customerNumber must not be empty.');
        }
        if ($companyName === '') {
            throw new InvalidArgumentException('PickupOrderRequest: companyName must not be empty.');
        }
    }

    public function asTest(): self
    {
        return new self(
            $this->service,
            $this->countryCode,
            $this->customerNumber,
            $this->companyName,
            $this->pickupAddress,
            $this->pickupDate,
            $this->pickupDetails,
            $this->pickupTimeZone,
            true,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = [
            'service' => $this->service->value,
            'countryCode' => $this->countryCode->value,
            'customerInformation' => [
                'customerNumber' => $this->customerNumber,
                'companyName' => $this->companyName,
            ],
            'pickupAddress' => $this->pickupAddress->toArray(),
            'pickupDate' => $this->pickupDate->format('Y-m-d'),
        ];
        if ($this->pickupTimeZone !== null) {
            $a['pickupTimeZone'] = $this->pickupTimeZone;
        }
        if ($this->pickupDetails !== null) {
            $a['pickupDetails'] = $this->pickupDetails->toArray();
        }

        return $a;
    }
}
