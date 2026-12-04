<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * A start/end date-time pair ({"startDateTime", "endDateTime"}), as Bring
 * uses for customerSpecifiedDelivery / customerSpecifiedDispatch in booking
 * requests and expectedDeliveryWindow / expectedPickupWindow in responses.
 */
final class TimeWindow
{
    public function __construct(
        public readonly \DateTimeInterface $start,
        public readonly \DateTimeInterface $end,
    ) {
    }

    /** @param array<mixed, mixed>|null $a */
    public static function fromArray(?array $a): ?self
    {
        if ($a === null) {
            return null;
        }
        $start = ResponseValue::dateTime($a['startDateTime'] ?? null);
        $end = ResponseValue::dateTime($a['endDateTime'] ?? null);

        return $start !== null && $end !== null ? new self($start, $end) : null;
    }

    /** @return array{startDateTime: string, endDateTime: string} */
    public function toArray(): array
    {
        return [
            'startDateTime' => $this->start->format(\DateTimeInterface::ATOM),
            'endDateTime' => $this->end->format(\DateTimeInterface::ATOM),
        ];
    }
}
