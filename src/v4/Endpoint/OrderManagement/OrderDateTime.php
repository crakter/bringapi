<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\OrderManagement;

/**
 * One entry of OrderSet.dateAndTimes: {"date", "subClass", "time"} (plus the
 * optional dstIndicator and timeZone). Bring sends date and time as two
 * separate ISO-8601 date-times; they are kept verbatim.
 */
final class OrderDateTime
{
    public function __construct(
        /** E.g. DELIVERY_DATE_REQUESTED, DEPARTURE_DATE_REQUESTED, ACCEPTED_DATE. */
        public readonly ?string $subClass,
        public readonly ?string $date,
        public readonly ?string $time,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            subClass: Json::string($a['subClass'] ?? null),
            date: Json::string($a['date'] ?? null),
            time: Json::string($a['time'] ?? null),
            raw: $a,
        );
    }
}
