<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\EventCast;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\EventCast\AbstractEventCastEndpoint;
use Bring\Api\Endpoint\EventCast\BatchTrackingWebhookRequest;
use Bring\Api\Endpoint\EventCast\DeleteTrackingWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\EventCastApi;
use Bring\Api\Endpoint\EventCast\EventCastValues;
use Bring\Api\Endpoint\EventCast\GetTrackingWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\ListTrackingWebhooksEndpoint;
use Bring\Api\Endpoint\EventCast\RegisterTrackingWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\RegisterTrackingWebhooksEndpoint;
use Bring\Api\Endpoint\EventCast\TrackingWebhook;
use Bring\Api\Endpoint\EventCast\TrackingWebhookRequest;
use Bring\Api\Endpoint\EventCast\WebhookConfiguration;
use Bring\Api\Endpoint\EventCast\WebhookHeader;
use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventCastApi::class)]
#[CoversClass(AbstractEventCastEndpoint::class)]
#[CoversClass(RegisterTrackingWebhookEndpoint::class)]
#[CoversClass(RegisterTrackingWebhooksEndpoint::class)]
#[CoversClass(ListTrackingWebhooksEndpoint::class)]
#[CoversClass(GetTrackingWebhookEndpoint::class)]
#[CoversClass(DeleteTrackingWebhookEndpoint::class)]
#[CoversClass(TrackingWebhookRequest::class)]
#[CoversClass(BatchTrackingWebhookRequest::class)]
#[CoversClass(TrackingWebhook::class)]
#[CoversClass(WebhookConfiguration::class)]
#[CoversClass(WebhookHeader::class)]
#[CoversClass(EventCastValues::class)]
final class TrackingWebhooksTest extends TestCase
{
    private const ID = '507eae17-40a6-413b-bf2f-5754825be830';

    public function testRegisterSendsTheDocumentedBody(): void
    {
        $client = new RecordingClient([self::fixtureResponse('tracking-webhook.json', 201)]);

        $webhook = self::api($client)->registerTrackingWebhook(new TrackingWebhookRequest(
            '7XXXXXXXXXXXXX123',
            self::configuration(),
            [TrackingEventStatus::DELIVERED, TrackingEventStatus::IN_TRANSIT, 'DEVIATION'],
        ));

        $request = $client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertEquals(self::fixtureJson('register-tracking-request.json'), self::decode((string) $request->getBody()));

        self::assertSame(self::ID, $webhook->id);
        self::assertSame('7XXXXXXXXXXXXX123', $webhook->trackingId);
        self::assertSame('abcThis-isAn-Authentication-Combination-123ABC', $webhook->authenticator);
        self::assertSame(['DELIVERED', 'IN_TRANSIT', 'DEVIATION'], $webhook->eventGroups);
        self::assertNotNull($webhook->configuration);
        self::assertSame('https://domain.com/bring/callback', $webhook->configuration->url);
        self::assertSame('application/json', $webhook->configuration->contentType);
        self::assertSame('x-api-username', $webhook->configuration->headers[0]->key);
        self::assertNull($webhook->configuration->headers[0]->value, 'Bring never returns header values');
        self::assertEquals(new \DateTimeImmutable('2022-10-24T07:40:31+00:00'), $webhook->created);
        self::assertEquals(new \DateTimeImmutable('2022-11-23T07:40:31+00:00'), $webhook->expiry);
    }

    public function testRegisterSendsTheAuthenticatorWhenGiven(): void
    {
        $request = new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), ['DELIVERED'], 'my-authenticator');

        self::assertSame('my-authenticator', $request->toArray()['authenticator'] ?? null);
        self::assertArrayNotHasKey(
            'authenticator',
            (new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), ['DELIVERED']))->toArray(),
        );
    }

    public function testRegisterBatchSendsTheDocumentedBody(): void
    {
        $client = new RecordingClient([self::fixtureResponse('batch-tracking-webhooks.json')]);

        $webhooks = self::api($client)->registerTrackingWebhooks(new BatchTrackingWebhookRequest(
            ['7XXXXXXXXXXXXX123', '7XXXXXXXXXXXXX456'],
            self::configuration(),
            ['DELIVERED', 'IN_TRANSIT', 'DEVIATION'],
        ));

        $request = $client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.bring.com/event-cast/batch/api/v1/webhooks', (string) $request->getUri());
        self::assertEquals(self::fixtureJson('register-batch-request.json'), self::decode((string) $request->getBody()));

        self::assertCount(2, $webhooks);
        self::assertSame('7XXXXXXXXXXXXX123', $webhooks[0]->trackingId);
        self::assertSame('e95cefa0-959c-4f5e-bcbe-941896c0c9a4', $webhooks[1]->id);
    }

    public function testBatchAcceptsAtMostOneHundredTrackingIds(): void
    {
        $ids = array_map(static fn (int $i): string => sprintf('70000000000%04d', $i), range(1, 100));
        self::assertCount(100, (new BatchTrackingWebhookRequest($ids, self::configuration(), ['DELIVERED']))->trackingIds);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at most 100');
        new BatchTrackingWebhookRequest([...$ids, '700000000000101'], self::configuration(), ['DELIVERED']);
    }

    public function testBatchNeedsATrackingId(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BatchTrackingWebhookRequest([], self::configuration(), ['DELIVERED']);
    }

    public function testListReturnsTheWebhooks(): void
    {
        $client = new RecordingClient([self::fixtureResponse('tracking-webhooks.json')]);

        $webhooks = self::api($client)->trackingWebhooks();

        self::assertSame('GET', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks', (string) $client->lastRequest()->getUri());
        self::assertCount(2, $webhooks);
        self::assertSame('7XXXXXXXXXXXXX456', $webhooks[1]->trackingId);
        self::assertSame('http://localhost:8888/some/random/location', $webhooks[1]->configuration?->url);
    }

    public function testGetFetchesOneWebhook(): void
    {
        $client = new RecordingClient([self::fixtureResponse('tracking-webhook.json')]);

        $webhook = self::api($client)->trackingWebhook(self::ID);

        self::assertSame('GET', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks/' . self::ID, (string) $client->lastRequest()->getUri());
        self::assertSame(self::ID, $webhook->id);
    }

    public function testDeleteSendsDeleteAndAcceptsNoContent(): void
    {
        $client = new RecordingClient([new Response(204), new Response(204)]);
        $api = self::api($client);

        $api->deleteTrackingWebhook(self::ID);
        self::assertSame('DELETE', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/webhooks/' . self::ID, (string) $client->lastRequest()->getUri());

        $api->deleteTrackingWebhook(self::ID, includeWebhook: true);
        self::assertSame('includeWebhook=true', $client->lastRequest()->getUri()->getQuery());
    }

    public function testIdIsEncodedIntoThePath(): void
    {
        $client = new RecordingClient([self::fixtureResponse('tracking-webhook.json')]);

        self::api($client)->trackingWebhook('a/b?c');

        self::assertSame('/event-cast/api/v1/webhooks/a%2Fb%3Fc', $client->lastRequest()->getUri()->getPath());
    }

    public function testEmptyIdIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new GetTrackingWebhookEndpoint(' ');
    }

    public function testDuplicateWebhookIsABringApiException(): void
    {
        $client = new RecordingClient([self::fixtureResponse('error-duplicate.json', 409)]);

        try {
            self::api($client)->registerTrackingWebhook(
                new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), ['DELIVERED']),
            );
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(409, $e->getStatusCode());
            self::assertSame('Webhook Subscription already exists.', $e->getErrors()[0]->message);
        }
    }

    public function testWildcardEventsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('wildcards');
        new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), ['ALL']);
    }

    public function testAnEventIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), []);
    }

    public function testDocumentedLengthLimitsAreChecked(): void
    {
        try {
            new TrackingWebhookRequest('7XXXXXXXXXXXXX123', new WebhookConfiguration('https://example.com/' . str_repeat('a', 231)), ['DELIVERED']);
            self::fail('url over 250 characters must be rejected');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('url', $e->getMessage());
        }
        try {
            new TrackingWebhookRequest('7XXXXXXXXXXXXX123', self::configuration(), ['DELIVERED'], str_repeat('a', 41));
            self::fail('authenticator over 40 characters must be rejected');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('authenticator', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        new TrackingWebhookRequest('7XXXXXXXXXXXXX123', new WebhookConfiguration('https://example.com', [], str_repeat('a', 41)), ['DELIVERED']);
    }

    private static function configuration(): WebhookConfiguration
    {
        return new WebhookConfiguration('https://domain.com/bring/callback', [
            new WebhookHeader('x-api-username', 'bring-event-cast'),
            new WebhookHeader('x-api-key', 'secure-api-key'),
        ]);
    }

    private static function api(RecordingClient $client): EventCastApi
    {
        return new EventCastApi(
            ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client, retry: false)->transport(),
        );
    }

    private static function fixtureResponse(string $name, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], self::fixture($name));
    }

    private static function fixture(string $name): string
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($body);

        return $body;
    }

    private static function fixtureJson(string $name): mixed
    {
        return self::decode(self::fixture($name));
    }

    private static function decode(string $json): mixed
    {
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
