<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\ModifyDelivery;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Dto\Contact;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressRequest;
use Bring\Api\Endpoint\ModifyDelivery\ChangeCodEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ChangeCodRequest;
use Bring\Api\Endpoint\ModifyDelivery\ModifyDeliveryApi;
use Bring\Api\Endpoint\ModifyDelivery\ModifyDeliveryResponse;
use Bring\Api\Endpoint\ModifyDelivery\NewRecipientAddress;
use Bring\Api\Endpoint\ModifyDelivery\RecipientAddress;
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
#[CoversClass(ChangeAddressRequest::class)]
#[CoversClass(NewRecipientAddress::class)]
#[CoversClass(RecipientAddress::class)]
#[CoversClass(UpdateContactRequest::class)]
#[CoversClass(ChangeCodEndpoint::class)]
#[CoversClass(ChangeCodRequest::class)]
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
        $this->api->changeAddress(self::changeAddressRequest());

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/address', (string) $request->getUri());
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
    }

    public function testChangeAddressSendsDocumentedBody(): void
    {
        $this->api->changeAddress(self::changeAddressRequest());

        // Bring's request example, with the fee and currency the schema requires.
        $expected = <<<'JSON'
            {
              "changeAddressFee": 206.25,
              "currencyCode": "DKK",
              "newAddress": {
                "addressLine1": "ADDRESS_LINE_1",
                "addressLine2": "ADDRESS_LINE_1 CAN BE NULL OR EMPTY",
                "city": "OSLO",
                "countryCode": "NO",
                "emailAddress": " ",
                "phoneNumber": " ",
                "postalCode": "0121"
              },
              "oldAddress": {
                "addressLine1": "ADDRESS_LINE_1",
                "addressLine2": "ADDRESS_LINE_2",
                "city": "CITY",
                "countryCode": "NO",
                "postalCode": "2212"
              },
              "shipmentNumber": "SHIPMENT_NUMBER"
            }
            JSON;
        self::assertJsonStringEqualsJsonString($expected, (string) $this->client->lastRequest()->getBody());
    }

    public function testChangeAddressSendsNewContactDetailsAndOmitsMissingAddressLine2(): void
    {
        $request = new ChangeAddressRequest(
            'SHIPMENT_NUMBER',
            new NewRecipientAddress('Storgata 1', '0121', 'OSLO', 'no', emailAddress: 'a@example.com', phoneNumber: '+4712345678'),
            new RecipientAddress('Gamleveien 2', '2212', 'KONGSVINGER', Country::NO),
            '206.25',
            'NOK',
        );

        $body = $request->toArray();
        self::assertSame(206.25, $body['changeAddressFee']);
        self::assertSame('NO', $body['newAddress']['countryCode']);
        self::assertSame('a@example.com', $body['newAddress']['emailAddress']);
        self::assertSame('+4712345678', $body['newAddress']['phoneNumber']);
        self::assertArrayNotHasKey('addressLine2', $body['newAddress']);
        self::assertArrayNotHasKey('addressLine2', $body['oldAddress']);
    }

    public function testChangeAddressRejectsCountriesBringDoesNotServe(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('countryCode must be one of NO, SE, DK');
        new RecipientAddress('Street 1', '12345', 'Helsinki', Country::FI);
    }

    public function testChangeAddressRejectsNonNumericFee(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ChangeAddressRequest(
            'SHIPMENT_NUMBER',
            new NewRecipientAddress('Storgata 1', '0121', 'OSLO', Country::NO),
            new RecipientAddress('Gamleveien 2', '2212', 'KONGSVINGER', Country::NO),
            'free',
            'NOK',
        );
    }

    public function testChangeAddressRejectsEmptyRequiredAddressField(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('NewRecipientAddress: city must not be empty.');
        new NewRecipientAddress('Storgata 1', '0121', '', Country::NO);
    }

    private static function changeAddressRequest(): ChangeAddressRequest
    {
        return new ChangeAddressRequest(
            shipmentNumber: 'SHIPMENT_NUMBER',
            newAddress: new NewRecipientAddress(
                addressLine1: 'ADDRESS_LINE_1',
                postalCode: '0121',
                city: 'OSLO',
                countryCode: Country::NO,
                addressLine2: 'ADDRESS_LINE_1 CAN BE NULL OR EMPTY',
            ),
            oldAddress: new RecipientAddress(
                addressLine1: 'ADDRESS_LINE_1',
                postalCode: '2212',
                city: 'CITY',
                countryCode: Country::NO,
                addressLine2: 'ADDRESS_LINE_2',
            ),
            changeAddressFee: 206.25,
            currencyCode: 'DKK',
        );
    }

    public function testUpdateContactDetailsPostsToDocumentedPath(): void
    {
        $this->api->updateContactDetails(new UpdateContactRequest('CONSIGNMENTNUMBER', 'email@test.com'));

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/contactDetails', (string) $request->getUri());
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
    }

    public function testUpdateContactDetailsSendsDocumentedFlatBody(): void
    {
        $this->api->updateContactDetails(new UpdateContactRequest('CONSIGNMENTNUMBER', 'email@test.com', '+47XXXXXXXX'));

        self::assertJsonStringEqualsJsonString(
            '{"consignmentNumber":"CONSIGNMENTNUMBER","email":"email@test.com","phoneNumber":"+47XXXXXXXX"}',
            (string) $this->client->lastRequest()->getBody(),
        );
    }

    public function testUpdateContactDetailsLeavesOutTheFieldThatDoesNotChange(): void
    {
        self::assertSame(
            ['consignmentNumber' => 'CONSIGNMENTNUMBER', 'phoneNumber' => '+4712345678'],
            (new UpdateContactRequest('CONSIGNMENTNUMBER', phoneNumber: '+4712345678'))->toArray(),
        );
    }

    public function testUpdateContactDetailsFromContactDto(): void
    {
        $request = UpdateContactRequest::fromContact('CONSIGNMENTNUMBER', new Contact(name: 'Ola', email: 'ola@example.com', mobileNumber: '+4798765432'));

        self::assertSame(
            ['consignmentNumber' => 'CONSIGNMENTNUMBER', 'email' => 'ola@example.com', 'phoneNumber' => '+4798765432'],
            $request->toArray(),
        );
    }

    public function testUpdateContactDetailsRejectsEmptyRequest(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('give an email, a phoneNumber or both');
        new UpdateContactRequest('CONSIGNMENTNUMBER');
    }

    public function testUpdateContactDetailsRequiresCountryPrefixOnPhone(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UpdateContactRequest('CONSIGNMENTNUMBER', phoneNumber: '98765432');
    }

    public function testChangeCashOnDeliveryPostsDocumentedBody(): void
    {
        $this->api->changeCashOnDelivery(new ChangeCodRequest('SHIPMENT_NUMBER', '123.45', 0, 'NOK'));

        $request = $this->client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/cod', (string) $request->getUri());
        self::assertFalse($request->hasHeader(HeaderNames::TEST_MODE));
        self::assertSame(
            ['changeCodFee' => 0, 'currencyCode' => 'NOK', 'newCodAmount' => 123.45, 'shipmentNumber' => 'SHIPMENT_NUMBER'],
            json_decode((string) $request->getBody(), true),
        );
    }

    public function testChangeCashOnDeliveryRejectsNonNumericAmount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('newCodAmount must be numeric');
        new ChangeCodRequest('SHIPMENT_NUMBER', 'lots', 0, 'NOK');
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
