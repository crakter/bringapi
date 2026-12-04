<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * When a parcel is expected at a pickup point (`EstimatedDeliveryTime`).
 * Returned with withEstimatedDeliveryTime for services delivered to a
 * pickup point.
 *
 * @see PriceRequest::$pickupPoints
 */
final class EstimatedDeliveryTime
{
    /**
     * @param string|null $deliveryStartTime start of the arrival window, HH:MM
     * @param string|null $deliveryEndTime   end of the arrival window, HH:MM
     * @param string|null $shippingDate      dd.MM.yyyy
     */
    public function __construct(
        public readonly string $pickupPointId,
        public readonly ?string $pickupPointName,
        public readonly ?string $deliveryStartTime,
        public readonly ?string $deliveryEndTime,
        public readonly ?string $formattedExpectedDeliveryDate,
        public readonly ?string $shippingDate,
        public readonly ?int $workingDays,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            pickupPointId: Field::string($a['pickupPointId'] ?? null) ?? '',
            pickupPointName: Field::string($a['pickupPointName'] ?? null),
            deliveryStartTime: Field::string($a['deliveryStartTime'] ?? null),
            deliveryEndTime: Field::string($a['deliveryEndTime'] ?? null),
            formattedExpectedDeliveryDate: Field::string($a['formattedExpectedDeliveryDate'] ?? null),
            shippingDate: Field::string($a['shippingDate'] ?? null),
            workingDays: Field::int($a['workingDays'] ?? null),
        );
    }
}
