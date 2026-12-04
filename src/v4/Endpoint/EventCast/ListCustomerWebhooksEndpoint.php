<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/event-cast/api/v1/customer/webhooks — the
 * customer-number webhooks the user registered — or, with $all,
 * GET …/customer/webhooks/all — every webhook on the customer numbers the
 * user has access to (all of them for customer admins).
 *
 * Bring answers 404 when there are none; {@see EventCastApi} turns that
 * into an empty list.
 *
 * @extends AbstractEventCastEndpoint<list<CustomerWebhook>>
 */
final class ListCustomerWebhooksEndpoint extends AbstractEventCastEndpoint
{
    public function __construct(private readonly bool $all = false)
    {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function path(): string
    {
        return '/event-cast/api/v1/customer/webhooks' . ($this->all ? '/all' : '');
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return list<CustomerWebhook>
     */
    #[\Override]
    protected function parseDecoded(array $decoded): array
    {
        return CustomerWebhook::listFromArray($decoded);
    }
}
