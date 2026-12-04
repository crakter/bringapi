<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/event-cast/api/v1/customer/webhooks — answers
 * 201 with the created webhook.
 *
 * @extends AbstractEventCastEndpoint<CustomerWebhook>
 */
final class RegisterCustomerWebhookEndpoint extends AbstractEventCastEndpoint
{
    public function __construct(private readonly CustomerWebhookRequest $request)
    {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::POST;
    }

    #[\Override]
    protected function path(): string
    {
        return '/event-cast/api/v1/customer/webhooks';
    }

    /** @return array<mixed, mixed> */
    #[\Override]
    protected function jsonBody(): array
    {
        return $this->request->toArray();
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): CustomerWebhook
    {
        return CustomerWebhook::fromArray($decoded);
    }
}
