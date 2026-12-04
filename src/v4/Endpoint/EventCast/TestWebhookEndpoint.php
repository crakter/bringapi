<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Endpoint\Endpoint;
use Bring\Api\Http\AcceptType;
use Bring\Api\Http\HttpMethod;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;

/**
 * POST https://api.bring.com/event-cast/api/v1/webhooks/{webhookSubscriptionId}/test
 * — Bring sends a dummy callback to the webhook (tracking or customer
 * number) and answers in text/plain.
 *
 * Bring answers 200 whenever it ran the test, also when your endpoint
 * failed: the returned text holds the outcome.
 *
 * @implements Endpoint<string>
 */
final class TestWebhookEndpoint implements Endpoint
{
    /** Bring answers text/plain, its 400 errors possibly JSON. */
    private const ACCEPT = 'text/plain, application/json';

    private readonly string $id;

    public function __construct(string $webhookSubscriptionId)
    {
        $this->id = EventCastValues::pathSegment($webhookSubscriptionId);
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::POST;
    }

    /**
     * Bring answers text/plain. The request itself also accepts JSON
     * (`Accept: text/plain, application/json`) for its 400 errors.
     */
    #[\Override]
    public function accept(): AcceptType
    {
        return AcceptType::TEXT;
    }

    #[\Override]
    public function uri(UriFactoryInterface $uris): UriInterface
    {
        return $uris->createUri(AbstractEventCastEndpoint::BASE_URL . '/event-cast/api/v1/webhooks/' . $this->id . '/test');
    }

    #[\Override]
    public function buildRequest(
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
        UriFactoryInterface $uris,
    ): RequestInterface {
        return $requests
            ->createRequest($this->method()->value, $this->uri($uris))
            ->withHeader('Accept', self::ACCEPT);
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): string
    {
        return (string) $response->getBody();
    }
}
