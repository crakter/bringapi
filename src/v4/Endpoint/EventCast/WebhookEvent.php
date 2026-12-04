<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Enum\TrackingEventStatus;

/**
 * One callback Bring POSTs to your webhook URL:
 *
 *   {"status": "IN_TRANSIT", "id": "ad84cbca-…", "shipment": "SHIPMENTNUMBER",
 *    "package": "TESTPACKAGEDELIVERED", "created": "2019-03-16T14:58:48+0000",
 *    "pushed": "2019-03-16T14:58:49+0000"}
 *
 * Read it with {@see WebhookReceiver}. Bring sends times in UTC.
 */
final class WebhookEvent
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        /** Bring's event status, e.g. "IN_TRANSIT"; see {@see eventStatus()}. */
        public readonly string $status,
        public readonly ?string $id,
        /** Shipment (consignment) number. */
        public readonly ?string $shipment,
        /** Package number. */
        public readonly ?string $package,
        /** When the event happened. */
        public readonly ?\DateTimeImmutable $created,
        /** When Bring sent the callback. */
        public readonly ?\DateTimeImmutable $pushed,
        public readonly array $raw,
        /** The `X-bring-Correlation` header; quote it to Bring when reporting a problem. */
        public readonly ?string $correlationId = null,
    ) {
    }

    /** {@see $status} as an enum; statuses Bring adds later map to UNKNOWN. */
    public function eventStatus(): TrackingEventStatus
    {
        return TrackingEventStatus::fromApi($this->status);
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a, ?string $correlationId = null): self
    {
        return new self(
            status: EventCastValues::string($a['status'] ?? null) ?? '',
            id: EventCastValues::string($a['id'] ?? null),
            shipment: EventCastValues::string($a['shipment'] ?? null),
            package: EventCastValues::string($a['package'] ?? null),
            created: EventCastValues::date($a['created'] ?? null),
            pushed: EventCastValues::date($a['pushed'] ?? null),
            raw: $a,
            correlationId: $correlationId,
        );
    }
}
