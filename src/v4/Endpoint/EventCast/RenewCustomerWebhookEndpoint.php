<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/event-cast/api/v1/customer/webhooks/renew/{webhookSubscriptionId}
 * — extends a customer-number webhook and answers with it.
 *
 * @extends AbstractEventCastEndpoint<CustomerWebhook>
 */
final class RenewCustomerWebhookEndpoint extends AbstractEventCastEndpoint
{
    private readonly string $id;

    public function __construct(string $webhookSubscriptionId)
    {
        $this->id = self::idSegment($webhookSubscriptionId);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::POST;
    }

    #[\Override]
    protected function path(): string
    {
        return '/event-cast/api/v1/customer/webhooks/renew/' . $this->id;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): CustomerWebhook
    {
        return CustomerWebhook::fromArray($decoded);
    }
}
