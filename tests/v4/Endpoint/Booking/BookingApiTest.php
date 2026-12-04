<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Dto\Address;
use Bring\Api\Dto\Contact;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookingRequest;
use Bring\Api\Endpoint\Booking\PickupRequest;
use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Http\HeaderNames;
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
        );

        $resp = $api->booking()->book($request);

        $req = $client->lastRequest();
        self::assertSame('POST', $req->getMethod());
        self::assertSame('https://api.bring.com/booking/api/booking', (string) $req->getUri());
        self::assertSame('true', $req->getHeaderLine(HeaderNames::TEST_MODE));

        $body = json_decode((string) $req->getBody(), true);
        self::assertSame('1', $body['schemaVersion']);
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

        self::assertSame('BR-1', $resp->consignments[0]->confirmation);
    }

    public function testPickupTestFlagIsSentAsHeaderOnly(): void
    {
        $client = new RecordingClient([new Response(200, [], '{}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $api->booking()->pickup(new PickupRequest(
            customerNumber: 'PARCELS_NORWAY-10001234567',
            pickupAddress: new Address('Sender Co', 'Sandakerveien 24c', null, '0473', 'Oslo', Country::NO),
            readyAt: new \DateTimeImmutable('2030-01-02 09:00'),
            closingAt: new \DateTimeImmutable('2030-01-02 17:00'),
            numberOfPackages: 1,
            totalWeightInKg: 2,
            testIndicator: true,
        ));

        $req = $client->lastRequest();
        self::assertSame('true', $req->getHeaderLine(HeaderNames::TEST_MODE));
        $body = json_decode((string) $req->getBody(), true);
        self::assertIsArray($body);
        self::assertArrayNotHasKey('testIndicator', $body);
    }
}
