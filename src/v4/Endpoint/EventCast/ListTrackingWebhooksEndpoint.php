<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/event-cast/api/v1/webhooks — the user's
 * webhooks on tracking numbers.
 *
 * @extends AbstractEventCastEndpoint<list<TrackingWebhook>>
 */
final class ListTrackingWebhooksEndpoint extends AbstractEventCastEndpoint
{
    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function path(): string
    {
        return '/event-cast/api/v1/webhooks';
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return list<TrackingWebhook>
     */
    #[\Override]
    protected function parseDecoded(array $decoded): array
    {
        return TrackingWebhook::listFromArray($decoded);
    }
}
