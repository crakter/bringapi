<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * confirmation.links / confirmation.returnLinks of a booking response
 * (DtoLinks in Bring's Booking API spec).
 */
final class BookingLinks
{
    public function __construct(
        /** URL of the label PDF. */
        public readonly ?string $labels,
        public readonly ?string $labelArchiveUrl,
        public readonly ?string $waybill,
        public readonly ?string $tracking,
    ) {
    }

    /** @param array<mixed, mixed>|null $a */
    public static function fromArray(?array $a): ?self
    {
        if ($a === null) {
            return null;
        }

        return new self(
            labels: ResponseValue::string($a['labels'] ?? null),
            labelArchiveUrl: ResponseValue::string($a['labelArchiveUrl'] ?? null),
            waybill: ResponseValue::string($a['waybill'] ?? null),
            tracking: ResponseValue::string($a['tracking'] ?? null),
        );
    }
}
