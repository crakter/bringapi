<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

/**
 * A webhook on a shipment or package number, as Bring returns it
 * (`SubscriptionWebhook`). Header values are never returned.
 */
final class TrackingWebhook
{
    /**
     * @param list<string>        $eventGroups
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $trackingId,
        public readonly ?WebhookConfiguration $configuration,
        public readonly array $eventGroups,
        public readonly ?string $authenticator,
        public readonly ?\DateTimeImmutable $created,
        public readonly ?\DateTimeImmutable $expiry,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            id: EventCastValues::string($a['id'] ?? null) ?? '',
            trackingId: EventCastValues::string($a['trackingId'] ?? null) ?? '',
            configuration: is_array($a['configuration'] ?? null) ? WebhookConfiguration::fromArray($a['configuration']) : null,
            eventGroups: EventCastValues::stringList($a['event_groups'] ?? null),
            authenticator: EventCastValues::string($a['authenticator'] ?? null),
            created: EventCastValues::date($a['created'] ?? null),
            expiry: EventCastValues::date($a['expiry'] ?? null),
            raw: $a,
        );
    }

    /**
     * @param array<mixed, mixed> $items
     * @return list<self>
     */
    public static function listFromArray(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $out[] = self::fromArray($item);
            }
        }

        return $out;
    }
}
