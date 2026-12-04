<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Dto\Address;
use Bring\Api\Dto\Contact;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookingProduct;
use Bring\Api\Endpoint\Booking\BookingRequest;
use Bring\Api\Endpoint\Booking\Consignment;
use Bring\Api\Endpoint\Booking\LabelGeneration;
use Bring\Api\Endpoint\Booking\PickupRequest;
use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Tests\Endpoint\CustomerInfo\CustomerInfoApiTest;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(\Bring\Api\Endpoint\Booking\BookingApi::class)]
final class BookingApiTest extends TestCase
{
    public function testBookSerialisesAndPostsToCorrectUrl(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"consignments":[{"confirmation":{"consignmentNumber":"BR-1"}}]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $sender = new Address(
            name: 'Sender Co',
            addressLine: 'Sandakerveien 24c',
            addressLine2: null,
            postalCode: '0473',
            city: 'Oslo',
            countryCode: Country::NO,
            contact: new Contact('Eve Sender', 'eve@example.com'),
        );
        $recipient = new Address(
            name: 'Recipient Co',
            addressLine: 'Storgata 1',
            addressLine2: null,
            postalCode: '5003',
            city: 'Bergen',
            countryCode: Country::NO,
        );
        $request = BookingRequest::single(
            schemaVersion: '1',
            customerNumber: 'PARCELS_NORWAY-10001234567',
            product: Product::BUSINESS_PARCEL,
            sender: $sender,
            recipient: $recipient,
            packages: [new Package(weightInKg: 2)],
            additional: [AdditionalService::EVARSLING],
            testIndicator: true,
            shippingDateTime: new \DateTimeImmutable('2026-12-07T10:00:00+01:00'),
        );

        $resp = $api->booking()->book($request);

        $req = $client->lastRequest();
        self::assertSame('POST', $req->getMethod());
        self::assertSame('https://api.bring.com/booking/api/create', (string) $req->getUri());
        self::assertSame('true', $req->getHeaderLine(HeaderNames::TEST_MODE));

        $body = json_decode((string) $req->getBody(), true);
        self::assertArrayNotHasKey('schemaVersion', $body, 'DtoBookingRequest has no schemaVersion field');
        self::assertArrayNotHasKey('customerNumber', $body, 'customerNumber must not be at request root — Bring expects it under consignments[].product');
        self::assertSame('PARCELS_NORWAY-10001234567', $body['consignments'][0]['product']['customerNumber']);
        // Bring discontinued the body flag (BOOK-INPUT-030); the header
        // above is the only supported way to mark a test booking.
        self::assertArrayNotHasKey('testIndicator', $body);
        // Booking API expects the numeric service code, not the string enum
        // value (which the Shipping Guide uses). BUSINESS_PARCEL → "5000".
        self::assertSame('5000', $body['consignments'][0]['product']['id']);
        self::assertSame('2084', $body['consignments'][0]['product']['additionalServices'][0]['id']);
        self::assertSame('Sender Co', $body['consignments'][0]['parties']['sender']['name']);
        self::assertSame('NO', $body['consignments'][0]['parties']['recipient']['countryCode']);
        self::assertSame('2026-12-07T10:00:00+01:00', $body['consignments'][0]['shippingDateTime']);

        self::assertSame('BR-1', $resp->consignments[0]->confirmation);
    }

    public function testLegacyPickupIsSentToThePickupApi(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupConfirmation":{"status":"OK","packageNumber":"123456789012345678","url":"https://www.mybring.com/order-pickup/receipt/x"},"errors":null}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $resp = $api->booking()->pickup(new PickupRequest(
            customerNumber: 'PARCELS_NORWAY-10001234567',
            pickupAddress: new Address(
                'Sender Co',
                'Sandakerveien 24c',
                null,
                '0473',
                'Oslo',
                Country::NO,
                contact: new Contact('Eve Sender', 'eve@example.com', '+4712345678'),
            ),
            readyAt: new \DateTimeImmutable('2030-01-02 09:00', new \DateTimeZone('Europe/Oslo')),
            closingAt: new \DateTimeImmutable('2030-01-02 17:00', new \DateTimeZone('Europe/Oslo')),
            numberOfPackages: 2,
            totalWeightInKg: 3,
            additionalInformation: 'Hentes på baksiden',
            testIndicator: true,
        ));

        $req = $client->lastRequest();
        self::assertSame('https://api.bring.com/pickup/api/create', (string) $req->getUri());
        self::assertSame('true', $req->getHeaderLine(HeaderNames::TEST_MODE));
        self::assertEquals([
            'service' => 'PARCEL',
            'countryCode' => 'NO',
            'customerInformation' => ['customerNumber' => 'PARCELS_NORWAY-10001234567', 'companyName' => 'Sender Co'],
            'pickupAddress' => [
                'street' => 'Sandakerveien 24c',
                'postalCode' => '0473',
                'city' => 'Oslo',
                'email' => 'eve@example.com',
                'phoneNumber' => '+4712345678',
                'contactName' => 'Eve Sender',
                'message' => 'Hentes på baksiden',
            ],
            'pickupDate' => '2030-01-02',
            'pickupTimeZone' => 'Europe/Oslo',
            'pickupDetails' => ['packages' => ['count' => 2, 'weightInGrams' => 3000]],
        ], json_decode((string) $req->getBody(), true));

        self::assertSame('123456789012345678', $resp->confirmationNumber);
        self::assertSame('https://www.mybring.com/order-pickup/receipt/x', $resp->order?->url);
    }

    public function testLegacyCustomersCallsTheCustomerInfoApi(): void
    {
        $client = new RecordingClient([new Response(200, [], CustomerInfoApiTest::SPEC_EXAMPLE)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $resp = $api->booking()->customers();

        self::assertSame('https://api.bring.com/customer-info/customers', (string) $client->lastRequest()->getUri());
        self::assertCount(2, $resp->customers);
        self::assertSame('5', $resp->customers[0]['customerNumber']);
        self::assertSame('Demo customer (00000000005)', $resp->customers[0]['name']);
        self::assertSame('NO', $resp->customers[0]['countryCode']);
        self::assertContains('PICKUP_PARCEL', $resp->customers[0]['products']);
    }

    public function testShippingDateTimeDefaultsToNowBecauseBringRequiresIt(): void
    {
        $address = new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO);
        $before = new \DateTimeImmutable('-1 second');

        $consignment = new Consignment(new BookingProduct(Product::BUSINESS_PARCEL), $address, $address, [new Package(weightInKg: 1)]);

        self::assertGreaterThanOrEqual($before, $consignment->shippingDateTime);
        self::assertSame(
            $consignment->shippingDateTime->format(\DateTimeInterface::ATOM),
            $consignment->toArray()['shippingDateTime'],
        );
    }

    public function testMoreThanOneConsignmentIsRejected(): void
    {
        $address = new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO);
        $consignment = new Consignment(new BookingProduct(Product::BUSINESS_PARCEL), $address, $address, [new Package(weightInKg: 1)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('BOOK-INPUT-005');
        new BookingRequest('1', '5', [$consignment, $consignment]);
    }

    public function testCreateBuildsASingleConsignmentRequest(): void
    {
        $address = new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO);
        $consignment = new Consignment(new BookingProduct(Product::BUSINESS_PARCEL), $address, $address, [new Package(weightInKg: 1)]);

        $request = BookingRequest::create('5', $consignment, testIndicator: true);

        self::assertSame([$consignment], $request->consignments);
        self::assertTrue($request->testIndicator);
        self::assertSame(['consignments'], array_keys($request->toArray()));
        self::assertSame('5', $request->toArray()['consignments'][0]['product']['customerNumber']);
    }

    public function testLabelGenerationOptionAndAsTestKeepIt(): void
    {
        $address = new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO);
        $consignment = new Consignment(new BookingProduct(Product::BUSINESS_PARCEL), $address, $address, [new Package(weightInKg: 1)]);

        $request = BookingRequest::create('5', $consignment, labelGeneration: LabelGeneration::NONE)->asTest();

        self::assertTrue($request->testIndicator);
        self::assertSame(['label' => ['generation' => 'NONE']], $request->toArray()['options']);
        self::assertArrayNotHasKey('options', BookingRequest::create('5', $consignment)->toArray());
    }

    public function testErrorTypesListsBookingErrorCodes(): void
    {
        // Start of the spec's "Error Response" example.
        $client = new RecordingClient([new Response(200, [], '{"errorTypes":[{"code":"BOOK-INPUT-001","message":"Bad request","suffixable":false},{"code":"BOOK-INPUT-005","message":"Multiple consignments in one booking is not supported","suffixable":false}]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $resp = $api->booking()->errorTypes();

        $req = $client->lastRequest();
        self::assertSame('GET', $req->getMethod());
        self::assertSame('https://api.bring.com/booking/api/errors', (string) $req->getUri());
        self::assertCount(2, $resp->errorTypes);
        self::assertSame(['code' => 'BOOK-INPUT-001', 'message' => 'Bad request', 'suffixable' => false], $resp->errorTypes[0]);
        self::assertSame('Multiple consignments in one booking is not supported', $resp->messageFor('BOOK-INPUT-005'));
        self::assertNull($resp->messageFor('NOPE'));
    }

    public function testCustomerNumberLongerThan35IsRejected(): void
    {
        $address = new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO);
        $consignment = new Consignment(new BookingProduct(Product::BUSINESS_PARCEL), $address, $address, [new Package(weightInKg: 1)]);

        $this->expectException(InvalidArgumentException::class);
        BookingRequest::create(str_repeat('1', 36), $consignment);
    }
}
