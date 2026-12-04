<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\EventCast;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\EventCast\EventCastApi;
use Bring\Api\Endpoint\EventCast\TestWebhookEndpoint;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventCastApi::class)]
#[CoversClass(TestWebhookEndpoint::class)]
final class TestWebhookTest extends TestCase
{
    private const ID = '507eae17-40a6-413b-bf2f-5754825be830';

    public function testReturnsBringsPlainTextReport(): void
    {
        // Bring's spec only says "text/plain"; the body is the test outcome.
        $client = new RecordingClient([
            new Response(200, ['Content-Type' => 'text/plain'], 'Webhook responded with status 500'),
        ]);

        $report = self::api($client)->testWebhook(self::ID);

        self::assertSame('Webhook responded with status 500', $report, 'a 200 with a failed delivery is still returned');
        $request = $client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks/' . self::ID . '/test', (string) $request->getUri());
        self::assertStringStartsWith('text/plain', $request->getHeaderLine('Accept'));
        self::assertSame('', (string) $request->getBody());
    }

    public function testUnknownWebhookRaisesNotFound(): void
    {
        $client = new RecordingClient([new Response(404, ['Content-Type' => 'text/plain'], 'Webhook not found')]);

        try {
            self::api($client)->testWebhook(self::ID);
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
        }
    }

    public function testEmptyIdIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TestWebhookEndpoint('');
    }

    private static function api(RecordingClient $client): EventCastApi
    {
        return new EventCastApi(
            ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client, retry: false)->transport(),
        );
    }
}
