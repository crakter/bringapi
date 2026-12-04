<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * confirmation.dateAndTimes of a booking response (DtoDateAndTimes).
 */
final class BookingDateAndTimes
{
    public function __construct(
        public readonly ?\DateTimeImmutable $earliestPickup,
        public readonly ?\DateTimeImmutable $expectedDelivery,
        public readonly ?TimeWindow $expectedDeliveryWindow,
        public readonly ?TimeWindow $expectedPickupWindow,
    ) {
    }

    /** @param array<mixed, mixed>|null $a */
    public static function fromArray(?array $a): ?self
    {
        if ($a === null) {
            return null;
        }

        return new self(
            earliestPickup: ResponseValue::dateTime($a['earliestPickup'] ?? null),
            expectedDelivery: ResponseValue::dateTime($a['expectedDelivery'] ?? null),
            expectedDeliveryWindow: TimeWindow::fromArray(ResponseValue::map($a['expectedDeliveryWindow'] ?? null)),
            expectedPickupWindow: TimeWindow::fromArray(ResponseValue::map($a['expectedPickupWindow'] ?? null)),
        );
    }
}
