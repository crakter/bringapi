<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

/**
 * A webhook on a customer number, as Bring returns it
 * (`CustomerSubscriptionDTO`, or `CustomerSubscriptionWithEmailDto` with
 * {@see $createdBy} from the "all webhooks" endpoint). Header values are
 * never returned.
 */
final class CustomerWebhook
{
    /**
     * @param list<string>        $eventSet
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $customerNumber,
        public readonly array $eventSet,
        public readonly ?WebhookConfiguration $configuration,
        public readonly ?\DateTimeImmutable $created,
        public readonly ?\DateTimeImmutable $expiry,
        /** E-mail of the user who registered it; only on {@see EventCastApi::accessibleCustomerWebhooks()}. */
        public readonly ?string $createdBy,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            id: EventCastValues::string($a['id'] ?? null) ?? '',
            customerNumber: EventCastValues::string($a['customerNumber'] ?? null) ?? '',
            eventSet: EventCastValues::stringList($a['eventSet'] ?? null),
            configuration: is_array($a['webhookConfiguration'] ?? null)
                ? WebhookConfiguration::fromArray($a['webhookConfiguration'])
                : null,
            created: EventCastValues::date($a['created'] ?? null),
            expiry: EventCastValues::date($a['expiry'] ?? null),
            createdBy: EventCastValues::string($a['createdBy'] ?? null),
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
