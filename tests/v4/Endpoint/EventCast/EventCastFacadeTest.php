<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\EventCast;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\EventCast\EventCastApi;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiClient::class)]
#[CoversClass(EventCastApi::class)]
final class EventCastFacadeTest extends TestCase
{
    public function testApiClientExposesEventCastWithItsCredentials(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], '[]')]);
        $bring = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client, retry: false);

        self::assertSame([], $bring->eventCast()->trackingWebhooks());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks', (string) $client->lastRequest()->getUri());
        self::assertSame('me@example.com', $client->lastRequest()->getHeaderLine('X-Mybring-API-Uid'));
    }
}
