<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * DELETE https://api.bring.com/event-cast/api/v1/webhooks/{webhookSubscriptionId}[?includeWebhook=true]
 * — answers 204 No Content.
 *
 * @extends AbstractEventCastEndpoint<null>
 */
final class DeleteTrackingWebhookEndpoint extends AbstractEventCastEndpoint
{
    private readonly string $id;

    /**
     * @param bool $includeWebhook sends `includeWebhook=true`; Bring's OpenAPI document lists
     *                             the flag (default false) without describing it
     */
    public function __construct(string $webhookSubscriptionId, private readonly bool $includeWebhook = false)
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
        return '/event-cast/api/v1/webhooks/' . $this->id;
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return $this->includeWebhook ? ['includeWebhook' => 'true'] : [];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): mixed
    {
        return null;
    }
}
