<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

final class TrackedPackage
{
    public function __construct(
        public readonly string $packageNumber,
        public readonly ?string $statusDescription,
        /** @var list<TrackedEvent> */
        public readonly array $events,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        public readonly ?string $productName = null,
        public readonly ?string $productCode = null,
        /**
         * Estimated delivery date as Bring formats it
         * (`dateOfEstimatedDelivery`), e.g. "20.04.2021"; null when Bring
         * has no estimate.
         */
        public readonly ?string $estimatedDeliveryDate = null,
        /** Start of the estimated delivery window (`estimatedTimeSpanOfDelivery.startTime`), e.g. "08:00". */
        public readonly ?string $estimatedDeliveryFrom = null,
        /** End of the estimated delivery window (`estimatedTimeSpanOfDelivery.endTime`), e.g. "16:00". */
        public readonly ?string $estimatedDeliveryTo = null,
        /**
         * Date a package waiting at a pickup point goes back to the sender
         * (`dateOfReturn`), as Bring formats it, e.g. "19.08.2021".
         */
        public readonly ?string $dateOfReturn = null,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $events = [];
        $set = $a['eventSet'] ?? $a['events'] ?? [];
        if (is_array($set)) {
            foreach ($set as $e) {
                if (is_array($e)) {
                    $events[] = TrackedEvent::fromArray($e);
                }
            }
        }

        $span = is_array($a['estimatedTimeSpanOfDelivery'] ?? null) ? $a['estimatedTimeSpanOfDelivery'] : [];

        return new self(
            packageNumber: (string) ($a['packageNumber'] ?? $a['packageId'] ?? ''),
            statusDescription: isset($a['statusDescription']) ? (string) $a['statusDescription'] : null,
            events: $events,
            raw: $a,
            productName: self::nonEmpty($a['productName'] ?? null),
            productCode: self::nonEmpty($a['productCode'] ?? null),
            estimatedDeliveryDate: self::nonEmpty($a['dateOfEstimatedDelivery'] ?? null),
            estimatedDeliveryFrom: self::nonEmpty($span['startTime'] ?? null),
            estimatedDeliveryTo: self::nonEmpty($span['endTime'] ?? null),
            dateOfReturn: self::nonEmpty($a['dateOfReturn'] ?? null),
        );
    }

    private static function nonEmpty(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
