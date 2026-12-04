<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Endpoint\Pickup\PickupAddress;
use Bring\Api\Endpoint\Pickup\PickupDetails;
use Bring\Api\Endpoint\Pickup\PickupOrderRequest;
use Bring\Api\Endpoint\Pickup\PickupPackages;
use Bring\Api\Endpoint\Pickup\PickupService;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * @deprecated since 4.x, use {@see PickupOrderRequest} with
 *             {@see \Bring\Api\Endpoint\Pickup\PickupApi::create()}. Bring
 *             moved pickups out of the Booking API; this request is
 *             translated to the Pickup API's PickupOrderApiRequestDto
 *             (see {@see toPickupOrderRequest()}).
 */
final class PickupRequest
{
    /**
     * @param Address $pickupAddress name → companyName; contact email and phone (or mobile) number are required by Bring
     * @param \DateTimeInterface $closingAt validated only: the Pickup API has no closing time
     * @param bool $testIndicator sends the X-Bring-Test-Indicator header
     *                            (Bring no longer accepts it in the body)
     */
    public function __construct(
        public readonly string $customerNumber,
        public readonly Address $pickupAddress,
        public readonly \DateTimeInterface $readyAt,
        public readonly \DateTimeInterface $closingAt,
        public readonly int $numberOfPackages,
        public readonly int $totalWeightInKg,
        public readonly ?string $additionalInformation = null,
        public readonly bool $testIndicator = false,
        public readonly PickupService $service = PickupService::PARCEL,
    ) {
        if ($customerNumber === '') {
            throw new InvalidArgumentException('PickupRequest: customerNumber must not be empty.');
        }
        if ($numberOfPackages < 1) {
            throw new InvalidArgumentException('PickupRequest: numberOfPackages must be >= 1.');
        }
        if ($closingAt < $readyAt) {
            throw new InvalidArgumentException('PickupRequest: closingAt must be >= readyAt.');
        }
    }

    /**
     * Translate to the Pickup API request: readyAt's date becomes
     * pickupDate (its region time zone, if any, pickupTimeZone); the package
     * count and total weight become pickupDetails.packages.
     */
    public function toPickupOrderRequest(): PickupOrderRequest
    {
        $a = $this->pickupAddress;
        $contact = $a->contact;
        $street = $a->addressLine2 !== null && $a->addressLine2 !== ''
            ? $a->addressLine . ', ' . $a->addressLine2
            : $a->addressLine;
        $zone = $this->readyAt->getTimezone()->getName();

        return new PickupOrderRequest(
            service: $this->service,
            countryCode: $a->countryCode,
            customerNumber: $this->customerNumber,
            companyName: $a->name,
            pickupAddress: new PickupAddress(
                street: $street,
                postalCode: $a->postalCode,
                city: $a->city,
                email: $contact?->email ?? '',
                phoneNumber: $contact?->phoneNumber ?? $contact?->mobileNumber ?? '',
                contactName: $contact?->name,
                message: $this->additionalInformation,
            ),
            pickupDate: $this->readyAt,
            pickupDetails: new PickupDetails(
                packages: new PickupPackages(count: $this->numberOfPackages, weightInGrams: $this->totalWeightInKg * 1000),
            ),
            pickupTimeZone: str_contains($zone, '/') ? $zone : null,
            testIndicator: $this->testIndicator,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->toPickupOrderRequest()->toArray();
    }
}
