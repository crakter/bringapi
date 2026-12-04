<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Http\Transport;

/**
 * Event Cast API — https://developer.bring.com/api/event-cast/.
 *
 * Registers webhooks so Bring pushes tracking events to your URL instead
 * of you polling the Tracking API. Webhooks on a shipment or package
 * number live for up to 30 days, or until it is delivered. Webhooks cannot
 * be edited after they have been created.
 */
final class EventCastApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /** Registers a webhook on one shipment or package number. */
    public function registerTrackingWebhook(TrackingWebhookRequest $request): TrackingWebhook
    {
        return $this->transport->send(new RegisterTrackingWebhookEndpoint($request));
    }

    /**
     * Registers the same webhook on up to 100 shipment or package numbers.
     *
     * @return list<TrackingWebhook>
     */
    public function registerTrackingWebhooks(BatchTrackingWebhookRequest $request): array
    {
        return $this->transport->send(new RegisterTrackingWebhooksEndpoint($request));
    }

    /** @return list<TrackingWebhook> */
    public function trackingWebhooks(): array
    {
        return $this->transport->send(new ListTrackingWebhooksEndpoint());
    }

    public function trackingWebhook(string $webhookSubscriptionId): TrackingWebhook
    {
        return $this->transport->send(new GetTrackingWebhookEndpoint($webhookSubscriptionId));
    }

    /**
     * @param bool $includeWebhook sends Bring's undocumented `includeWebhook=true` flag
     */
    public function deleteTrackingWebhook(string $webhookSubscriptionId, bool $includeWebhook = false): void
    {
        $this->transport->send(new DeleteTrackingWebhookEndpoint($webhookSubscriptionId, $includeWebhook));
    }
}
