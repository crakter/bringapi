<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\EventCast;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\EventCast\CustomerWebhook;
use Bring\Api\Endpoint\EventCast\CustomerWebhookRequest;
use Bring\Api\Endpoint\EventCast\DeleteCustomerWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\EventCastApi;
use Bring\Api\Endpoint\EventCast\GetCustomerWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\ListCustomerWebhooksEndpoint;
use Bring\Api\Endpoint\EventCast\RegisterCustomerWebhookEndpoint;
use Bring\Api\Endpoint\EventCast\RenewCustomerWebhookEndpoint;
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
#[CoversClass(RegisterCustomerWebhookEndpoint::class)]
#[CoversClass(ListCustomerWebhooksEndpoint::class)]
#[CoversClass(GetCustomerWebhookEndpoint::class)]
#[CoversClass(DeleteCustomerWebhookEndpoint::class)]
#[CoversClass(RenewCustomerWebhookEndpoint::class)]
#[CoversClass(CustomerWebhookRequest::class)]
#[CoversClass(CustomerWebhook::class)]
#[CoversClass(WebhookConfiguration::class)]
final class CustomerWebhooksTest extends TestCase
{
    private const ID = '6e5ee30a-1419-4cdf-b63d-e75fbd83720f';

    public function testRegisterSendsTheDocumentedBody(): void
    {
        $client = new RecordingClient([self::fixtureResponse('customer-webhook.json', 201)]);

        $webhook = self::api($client)->registerCustomerWebhook(new CustomerWebhookRequest(
            '123456789',
            new WebhookConfiguration('https://example.com', [
                new WebhookHeader('x-protection-header', '12345-67890'),
                new WebhookHeader('x-required-company-header', 'company@identification'),
            ]),
            [TrackingEventStatus::DELIVERED, TrackingEventStatus::DELIVERY_CHANGED, 'PRE_NOTIFIED'],
        ));

        $request = $client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks', (string) $request->getUri());
        self::assertEquals(self::fixtureJson('register-customer-request.json'), self::decode((string) $request->getBody()));

        self::assertSame(self::ID, $webhook->id);
        self::assertSame('123456789', $webhook->customerNumber);
        self::assertSame(['DELIVERED', 'DELIVERY_CHANGED', 'PRE_NOTIFIED'], $webhook->eventSet);
        self::assertNotNull($webhook->configuration);
        self::assertSame('https://example.com', $webhook->configuration->url);
        self::assertSame('x-protection-header', $webhook->configuration->headers[0]->key);
        self::assertNull($webhook->createdBy);
        // No offset in Bring's customer-webhook dates: read as UTC.
        self::assertEquals(new \DateTimeImmutable('2024-05-22T07:42:13.86645+00:00'), $webhook->created);
        self::assertEquals(new \DateTimeImmutable('2025-05-22T07:42:13.86645+00:00'), $webhook->expiry);
    }

    public function testListReturnsTheUsersWebhooks(): void
    {
        $client = new RecordingClient([self::fixtureResponse('customer-webhooks.json')]);

        $webhooks = self::api($client)->customerWebhooks();

        self::assertSame('GET', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks', (string) $client->lastRequest()->getUri());
        self::assertCount(2, $webhooks);
        self::assertSame('987654321', $webhooks[1]->customerNumber);
    }

    public function testListAnswersNotFoundWhenThereAreNoWebhooks(): void
    {
        $client = new RecordingClient([new Response(404), new Response(404)]);
        $api = self::api($client);

        self::assertSame([], $api->customerWebhooks());
        self::assertSame([], $api->accessibleCustomerWebhooks());
    }

    public function testListStillRaisesOtherErrors(): void
    {
        $client = new RecordingClient([self::fixtureResponse('error-customer-not-accessible.json', 401)]);

        try {
            self::api($client)->accessibleCustomerWebhooks();
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(401, $e->getStatusCode());
            self::assertSame('User does not have access rights on customer number', $e->getErrors()[0]->message);
        }
    }

    public function testAccessibleWebhooksIncludeTheirCreator(): void
    {
        $client = new RecordingClient([self::fixtureResponse('customer-webhooks-all.json')]);

        $webhooks = self::api($client)->accessibleCustomerWebhooks();

        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks/all', (string) $client->lastRequest()->getUri());
        self::assertCount(3, $webhooks);
        self::assertSame('employee-1@mailservice.com', $webhooks[0]->createdBy);
        self::assertSame('example-webhook-url-2', $webhooks[1]->configuration?->url);
        self::assertSame(['DELIVERED', 'PRE_NOTIFIED'], $webhooks[1]->eventSet);
    }

    public function testGetDeleteAndRenewUseTheIdInThePath(): void
    {
        $client = new RecordingClient([
            self::fixtureResponse('customer-webhook.json'),
            new Response(204),
            self::fixtureResponse('customer-webhook.json'),
        ]);
        $api = self::api($client);

        self::assertSame(self::ID, $api->customerWebhook(self::ID)->id);
        self::assertSame('GET', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks/' . self::ID, (string) $client->lastRequest()->getUri());

        $api->deleteCustomerWebhook(self::ID);
        self::assertSame('DELETE', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks/' . self::ID, (string) $client->lastRequest()->getUri());

        self::assertSame(self::ID, $api->renewCustomerWebhook(self::ID)->id);
        self::assertSame('POST', $client->lastRequest()->getMethod());
        self::assertSame('https://api.bring.com/event-cast/api/v1/customer/webhooks/renew/' . self::ID, (string) $client->lastRequest()->getUri());
    }

    public function testGetUnknownWebhookIsABringApiException(): void
    {
        $client = new RecordingClient([self::fixtureResponse('error-customer-not-found.json', 404)]);

        try {
            self::api($client)->customerWebhook(self::ID);
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertSame('No Customer Subscription found', $e->getErrors()[0]->message);
        }
    }

    public function testCustomerNumberIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomerWebhookRequest('', new WebhookConfiguration('https://example.com'), ['DELIVERED']);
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
