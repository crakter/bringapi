<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\Booking\ResponseValue;

/**
 * Response of POST /pickup/api/create:
 * {"pickupConfirmation": {status, packageNumber, url, earliestPickupDate,
 * latestPickupDate, isoFormattedEarliestPickupDateTime,
 * isoFormattedLatestPickupDateTime}, "errors": null}.
 */
final class PickupOrderResponse
{
    /** @param array<mixed, mixed> $raw */
    public function __construct(
        public readonly ?string $status,
        /** Pickup order number; also the {shipmentnumber} for modify/cancel. */
        public readonly ?string $packageNumber,
        /** Mybring receipt URL. */
        public readonly ?string $url,
        public readonly ?\DateTimeImmutable $earliestPickup,
        public readonly ?\DateTimeImmutable $latestPickup,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $c = ResponseValue::map($decoded['pickupConfirmation'] ?? null) ?? [];

        return new self(
            status: ResponseValue::string($c['status'] ?? null),
            packageNumber: ResponseValue::string($c['packageNumber'] ?? null),
            url: ResponseValue::string($c['url'] ?? null),
            earliestPickup: self::moment($c['isoFormattedEarliestPickupDateTime'] ?? null, $c['earliestPickupDate'] ?? null),
            latestPickup: self::moment($c['isoFormattedLatestPickupDateTime'] ?? null, $c['latestPickupDate'] ?? null),
            raw: $decoded,
        );
    }

    /** Prefer the ISO string; fall back to the epoch-milliseconds field. */
    private static function moment(mixed $iso, mixed $epochMillis): ?\DateTimeImmutable
    {
        $parsed = ResponseValue::dateTime($iso);
        if ($parsed !== null) {
            return $parsed;
        }
        $ms = ResponseValue::int($epochMillis);
        if ($ms === null) {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('U.u', sprintf('%d.%03d000', intdiv($ms, 1000), $ms % 1000));

        return $dt === false ? null : $dt;
    }
}
