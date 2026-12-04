<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /event-cast/api/v1/customer/webhooks — a webhook on every
 * shipment and package sent on a Mybring customer number.
 *
 * Bring keeps it for one year (365 days) unless it is deleted; renew it
 * with {@see EventCastApi::renewCustomerWebhook()}.
 */
final class CustomerWebhookRequest
{
    /** @var list<string> */
    public readonly array $eventSet;

    /**
     * @param list<TrackingEventStatus|string> $eventSet events to be notified about (`eventSet`)
     */
    public function __construct(
        public readonly string $customerNumber,
        public readonly WebhookConfiguration $configuration,
        array $eventSet,
    ) {
        if (trim($customerNumber) === '') {
            throw new InvalidArgumentException('CustomerWebhookRequest: customerNumber must not be empty.');
        }
        $this->eventSet = EventCastValues::eventNames($eventSet, 'CustomerWebhookRequest');
    }

    /**
     * @return array{customerNumber: string, eventSet: list<string>, webhookConfiguration: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'customerNumber' => $this->customerNumber,
            'eventSet' => $this->eventSet,
            'webhookConfiguration' => $this->configuration->toCustomerArray(),
        ];
    }
}
