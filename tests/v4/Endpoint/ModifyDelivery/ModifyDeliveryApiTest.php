<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\ModifyDelivery;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Dto\Address;
use Bring\Api\Dto\Contact;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressRequest;
use Bring\Api\Endpoint\ModifyDelivery\ModifyDeliveryApi;
use Bring\Api\Endpoint\ModifyDelivery\ModifyDeliveryResponse;
use Bring\Api\Endpoint\ModifyDelivery\StopShipmentEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\StopShipmentRequest;
use Bring\Api\Endpoint\ModifyDelivery\UpdateContactEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\UpdateContactRequest;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ModifyDeliveryApi::class)]
#[CoversClass(StopShipmentEndpoint::class)]
#[CoversClass(ChangeAddressEndpoint::class)]
#[CoversClass(UpdateContactEndpoint::class)]
#[CoversClass(ModifyDeliveryResponse::class)]
#[CoversClass(StopShipmentRequest::class)]
final class ModifyDeliveryApiTest extends TestCase
{
    private const CREATED = '{"code":"201","message":"Successfully submitted stop delivery order","title":"CREATED"}';

    private RecordingClient $client;

    private ModifyDeliveryApi $api;

    protected function setUp(): void
    {
        $this->client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::CREATED)]);
        $this->api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $this->client)
            ->withTestMode()
            ->modifyDelivery();
    }

    public function testStopShipmentPostsToDocumentedPath(): void
    {
        $this->api->stopShipment(new StopShipmentRequest('SHIPMENT_NUMBER'));

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/stop', (string) $request->getUri());
        // Modify Delivery has no test mode: the indicator must never be sent.
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
    }

    public function testStopShipmentSendsDocumentedBody(): void
    {
        $this->api->stopShipment(new StopShipmentRequest('SHIPMENT_NUMBER'));

        $request = $this->client->lastRequest();
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertJsonStringEqualsJsonString('{"shipmentNumber":"SHIPMENT_NUMBER"}', (string) $request->getBody());
    }

    public function testStopShipmentRejectsEmptyShipmentNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new StopShipmentRequest('');
    }

    public function testChangeAddressPostsToDocumentedPath(): void
    {
        $this->api->changeAddress(new ChangeAddressRequest(
            'SHIPMENT_NUMBER',
            new Address('Ola', 'ADDRESS_LINE_1', null, '0121', 'OSLO', Country::NO),
        ));

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/address', (string) $request->getUri());
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
    }

    public function testUpdateContactDetailsPostsToDocumentedPath(): void
    {
        $this->api->updateContactDetails(new UpdateContactRequest('CONSIGNMENTNUMBER', new Contact(email: 'email@test.com')));

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/contactDetails', (string) $request->getUri());
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
    }

    public function testParsesDocumentedCreatedAcknowledgement(): void
    {
        $response = $this->api->stopShipment(new StopShipmentRequest('SHIPMENT_NUMBER'));

        self::assertSame('201', $response->code);
        self::assertSame('CREATED', $response->status);
        self::assertSame('Successfully submitted stop delivery order', $response->message);
        self::assertTrue($response->isCreated());
    }

    public function testReadsStatusFieldFromPublishedSchema(): void
    {
        $response = ModifyDeliveryResponse::fromArray(['message' => 'ok', 'status' => 'CREATED']);

        self::assertSame('CREATED', $response->status);
        self::assertNull($response->code);
        self::assertTrue($response->isCreated());
    }

    public function testEmptyBodyIsNotReportedAsCreated(): void
    {
        $response = ModifyDeliveryResponse::fromArray([]);

        self::assertSame('', $response->status);
        self::assertFalse($response->isCreated());
    }

    public function testNoLongerEligibleSurfacesAsBringApiException(): void
    {
        $client = new RecordingClient([new Response(
            412,
            ['Content-Type' => 'application/json'],
            '{"code":"412","message":"Shipment is no longer eligible for modification.","title":"PRECONDITION_FAILED"}',
        )]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->modifyDelivery();

        try {
            $api->stopShipment(new StopShipmentRequest('SHIPMENT_NUMBER'));
            self::fail('Expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(412, $e->getStatusCode());
            self::assertSame('412', $e->getErrors()[0]->code);
            self::assertSame('Shipment is no longer eligible for modification.', $e->getErrors()[0]->message);
        }
    }
}
