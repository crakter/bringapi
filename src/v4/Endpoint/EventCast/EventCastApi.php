<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Exception\BringApiException;
use Bring\Api\Http\Transport;

/**
 * Event Cast API — https://developer.bring.com/api/event-cast/.
 *
 * Registers webhooks so Bring pushes tracking events to your URL instead
 * of you polling the Tracking API, either on a shipment or package number
 * (up to 30 days, or until delivered) or on a customer number (one year,
 * renewable). Webhooks cannot be edited after they have been created.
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

    /**
     * Makes Bring send a dummy callback to a webhook (tracking or customer
     * number) and returns Bring's text report of the outcome.
     *
     * Bring answers 200 whenever it ran the test, also when your endpoint
     * failed, so read the returned text; an unknown id raises a 404
     * {@see BringApiException}.
     */
    public function testWebhook(string $webhookSubscriptionId): string
    {
        return $this->transport->send(new TestWebhookEndpoint($webhookSubscriptionId));
    }

    /**
     * Registers a webhook on every shipment sent on a customer number; it
     * lasts one year unless renewed or deleted.
     */
    public function registerCustomerWebhook(CustomerWebhookRequest $request): CustomerWebhook
    {
        return $this->transport->send(new RegisterCustomerWebhookEndpoint($request));
    }

    /**
     * The customer-number webhooks this user registered; empty when there
     * are none (Bring answers 404).
     *
     * @return list<CustomerWebhook>
     */
    public function customerWebhooks(): array
    {
        return $this->listCustomerWebhooks(new ListCustomerWebhooksEndpoint());
    }

    /**
     * Every webhook on the customer numbers this user has access to: all of
     * them for a customer admin, else the user's own. Each carries
     * {@see CustomerWebhook::$createdBy}. Empty when there are none.
     *
     * @return list<CustomerWebhook>
     */
    public function accessibleCustomerWebhooks(): array
    {
        return $this->listCustomerWebhooks(new ListCustomerWebhooksEndpoint(all: true));
    }

    public function customerWebhook(string $webhookSubscriptionId): CustomerWebhook
    {
        return $this->transport->send(new GetCustomerWebhookEndpoint($webhookSubscriptionId));
    }

    public function deleteCustomerWebhook(string $webhookSubscriptionId): void
    {
        $this->transport->send(new DeleteCustomerWebhookEndpoint($webhookSubscriptionId));
    }

    /** Extends a customer-number webhook's lifetime and returns it with the new expiry. */
    public function renewCustomerWebhook(string $webhookSubscriptionId): CustomerWebhook
    {
        return $this->transport->send(new RenewCustomerWebhookEndpoint($webhookSubscriptionId));
    }

    /** @return list<CustomerWebhook> */
    private function listCustomerWebhooks(ListCustomerWebhooksEndpoint $endpoint): array
    {
        try {
            return $this->transport->send($endpoint);
        } catch (BringApiException $e) {
            if ($e->getStatusCode() === 404) {
                return [];
            }
            throw $e;
        }
    }
}
