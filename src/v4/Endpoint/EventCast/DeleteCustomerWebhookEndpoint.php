<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * DELETE https://api.bring.com/event-cast/api/v1/customer/webhooks/{webhookSubscriptionId}
 * — answers 204 No Content.
 *
 * @extends AbstractEventCastEndpoint<null>
 */
final class DeleteCustomerWebhookEndpoint extends AbstractEventCastEndpoint
{
    private readonly string $id;

    public function __construct(string $webhookSubscriptionId)
    {
        $this->id = self::idSegment($webhookSubscriptionId);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::DELETE;
    }

    #[\Override]
    protected function path(): string
    {
        return '/event-cast/api/v1/customer/webhooks/' . $this->id;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): mixed
    {
        return null;
    }
}
