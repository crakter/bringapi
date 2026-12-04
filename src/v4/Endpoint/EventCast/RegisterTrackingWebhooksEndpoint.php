<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/event-cast/batch/api/v1/webhooks — answers
 * 200 with one created webhook per tracking id.
 *
 * @extends AbstractEventCastEndpoint<list<TrackingWebhook>>
 */
final class RegisterTrackingWebhooksEndpoint extends AbstractEventCastEndpoint
{
    public function __construct(private readonly BatchTrackingWebhookRequest $request)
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
        return '/event-cast/batch/api/v1/webhooks';
    }

    /** @return array<mixed, mixed> */
    #[\Override]
    protected function jsonBody(): array
    {
        return $this->request->toArray();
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
