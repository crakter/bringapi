<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Http;

use Bring\Api\Auth\Credentials;
use Bring\Api\Auth\HeaderAuthorization;
use Bring\Api\Auth\NullAuthorization;
use Bring\Api\Dto\Address;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookEndpoint;
use Bring\Api\Endpoint\Booking\BookingRequest;
use Bring\Api\Endpoint\PostalCode\PostalCodeEndpoint;
use Bring\Api\Endpoint\Shipping\DeliveryTimeEndpoint;
use Bring\Api\Endpoint\Shipping\PriceEndpoint;
use Bring\Api\Endpoint\Shipping\PriceRequest;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\BringTransportException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Exception\UnexpectedResponseException;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Http\Transport;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;

#[CoversClass(Transport::class)]
final class TransportTest extends TestCase
{
    private HttpFactory $factory;

    #[\Override]
    protected function setUp(): void
    {
        $this->factory = new HttpFactory();
    }

    public function testAttachesAuthHeadersToRequest(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"valid":true,"result":"OSLO"}')]);
        $transport = new Transport(
            $client,
            $this->factory,
            $this->factory,
            $this->factory,
            new HeaderAuthorization(new Credentials('me@example.com', 'secretKey', 'https://example.com')),
        );

        $transport->send(new PostalCodeEndpoint('0150'));

        $req = $client->lastRequest();
        self::assertSame('me@example.com', $req->getHeaderLine(HeaderNames::AUTH_UID));
        self::assertSame('secretKey', $req->getHeaderLine(HeaderNames::AUTH_KEY));
    }

    public function testTestModeAttachesIndicator(): void
    {
        $client = new RecordingClient([new Response(200, [], '{}')]);
        $transport = (new Transport(
            $client,
            $this->factory,
            $this->factory,
            $this->factory,
            new HeaderAuthorization(new Credentials('me@example.com', 'k', 'https://example.com')),
        ))->withTestMode(true);

        $transport->send(new BookEndpoint(self::bookingRequest()));
        self::assertSame('true', $client->lastRequest()->getHeaderLine(HeaderNames::TEST_MODE));
    }

    public function testTestModeLeavesEndpointsWithoutTestSupportAlone(): void
    {
        // Bring honours the indicator on Booking and Pickup only; anywhere
        // else a "test" call acts on real data, so the header must not
        // suggest otherwise.
        $client = new RecordingClient([new Response(200, [], '{}')]);
        $transport = (new Transport(
            $client,
            $this->factory,
            $this->factory,
            $this->factory,
            new NullAuthorization(),
        ))->withTestMode(true);

        $transport->send(new PostalCodeEndpoint('0150'));
        self::assertFalse($client->lastRequest()->hasHeader(HeaderNames::TEST_MODE));
    }

    private static function bookingRequest(): BookingRequest
    {
        $address = new Address(
            name: 'Acme AS',
            addressLine: 'Testsvingen 12',
            addressLine2: null,
            postalCode: '0150',
            city: 'Oslo',
            countryCode: Country::NO,
        );

        return BookingRequest::single(
            schemaVersion: '1',
            customerNumber: 'PARCELS_NORWAY-10001123123',
            product: Product::BUSINESS_PARCEL,
            sender: $address,
            recipient: $address,
            packages: [new Package(weightInKg: 1)],
        );
    }

    public function testThrowsBringApiExceptionOnNon2xx(): void
    {
        $client = new RecordingClient([new Response(401, ['Content-Type' => 'application/json'], '{"errors":[{"code":"UNAUTHORIZED","description":"Invalid API key"}]}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        try {
            $transport->send(new PostalCodeEndpoint('0150'));
            self::fail('expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(401, $e->getStatusCode());
            self::assertCount(1, $e->getErrors());
            self::assertSame('UNAUTHORIZED', $e->getErrors()[0]->code);
            self::assertSame('Invalid API key', $e->getErrors()[0]->message);
            self::assertStringContainsString('HTTP 401', $e->getMessage());
            self::assertStringContainsString('UNAUTHORIZED', $e->getMessage());
        }
    }

    public function testApiExceptionMessageEmbedsFirstErrorButNotRawBody(): void
    {
        $client = new RecordingClient([new Response(400, ['Content-Type' => 'application/json'], '{"errors":[{"code":"BAD","description":"Missing field"}],"echo":"api_key=secretKey"}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        try {
            $transport->send(new PostalCodeEndpoint('0150'));
            self::fail('expected BringApiException');
        } catch (BringApiException $e) {
            self::assertStringContainsString('BAD', $e->getMessage());
            self::assertStringNotContainsString('secretKey', $e->getMessage(), 'raw response body must not leak via getMessage');
            self::assertStringNotContainsString('api_key', $e->getMessage());
            self::assertNotNull($e->getResponse(), 'PSR-7 response remains accessible for explicit callers');
        }
    }

    public function testUnparsableErrorBodyIsSurfacedInMessage(): void
    {
        // Bring occasionally returns a 4xx with a body that doesn't fit the
        // errors/messages envelope (plain text, HTML, a different JSON shape).
        // We must still surface enough of it that the operator can act on it
        // instead of collapsing to "no parsable error body".
        $body = 'Recipient postal code 1642 is not serviced by BUSINESS_PARCEL';
        $client = new RecordingClient([new Response(400, ['Content-Type' => 'text/plain'], $body)]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        try {
            $transport->send(new PostalCodeEndpoint('0150'));
            self::fail('expected BringApiException');
        } catch (BringApiException $e) {
            self::assertStringContainsString('HTTP 400', $e->getMessage());
            self::assertStringContainsString('postal code 1642', $e->getMessage());
            self::assertStringNotContainsString('no parsable error body', $e->getMessage());
        }
    }

    public function testUnparsableErrorBodyRedactsCredentialShapedValues(): void
    {
        // If the unparsable body happens to echo credential-shaped values,
        // they must be redacted before being embedded in getMessage().
        $body = '{"detail":"unauthorized","api_key":"secretKey","Authorization":"Basic abc"}';
        $client = new RecordingClient([new Response(401, ['Content-Type' => 'application/json'], $body)]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        try {
            $transport->send(new PostalCodeEndpoint('0150'));
            self::fail('expected BringApiException');
        } catch (BringApiException $e) {
            self::assertStringContainsString('HTTP 401', $e->getMessage());
            self::assertStringContainsString('unauthorized', $e->getMessage());
            self::assertStringNotContainsString('secretKey', $e->getMessage());
            self::assertStringNotContainsString('Basic abc', $e->getMessage());
        }
    }

    public function testTransportExceptionWrapsPsr18Failure(): void
    {
        $networkFail = new class ('boom') extends \RuntimeException implements ClientExceptionInterface {
        };
        $client = new RecordingClient([$networkFail]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $this->expectException(BringTransportException::class);
        $transport->send(new PostalCodeEndpoint('0150'));
    }

    public function testGuzzleBadResponseExceptionSurfacesAsBringApiException(): void
    {
        // A user-supplied Guzzle client with the default http_errors=true throws
        // BadResponseException on non-2xx — which implements ClientExceptionInterface.
        // We must surface it as a BringApiException, not a transport failure.
        $errorResponse = new Response(
            404,
            ['Content-Type' => 'application/json'],
            '{"errors":[{"code":"NOT_FOUND","description":"Unknown postal code"}]}',
        );
        $badResponse = new \GuzzleHttp\Exception\BadResponseException(
            'Server error',
            $this->factory->createRequest('GET', 'https://api.bring.com/'),
            $errorResponse,
        );
        $client = new RecordingClient([$badResponse]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        try {
            $transport->send(new PostalCodeEndpoint('0150'));
            self::fail('expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertSame('NOT_FOUND', $e->getErrors()[0]->code);
        }
    }

    public function testShippingPriceIsAPostWithEveryPackageInTheBody(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], '{"consignments":[]}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $request = new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '0150',
            toCountry: Country::NO,
            toPostalCode: '5003',
            packages: [['weightInGrams' => 1200], ['weightInGrams' => 800], ['weightInGrams' => 800]],
            products: [Product::PICKUP_PARCEL],
        );
        $transport->send(new PriceEndpoint($request));

        $sent = $client->lastRequest();
        // The GET form priced a multi-package request as one package however
        // the packages were written; the documented POST lists each of them.
        self::assertSame('POST', $sent->getMethod());
        self::assertSame('https://api.bring.com/shippingguide/api/v2/products', (string) $sent->getUri());
        self::assertSame('application/json', $sent->getHeaderLine('Content-Type'));

        $body = json_decode((string) $sent->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame(
            [1200, 800, 800],
            array_column($body['consignments'][0]['packages'], 'grossWeight'),
        );
        self::assertTrue($body['withPrice']);
    }

    public function testDeliveryTimeAsksForLeadTimes(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], '{"consignments":[]}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $transport->send(new DeliveryTimeEndpoint(new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '0150',
            toCountry: Country::NO,
            toPostalCode: '5003',
            packages: [['weightInGrams' => 1200]],
            products: [Product::PICKUP_PARCEL],
        )));

        $body = json_decode((string) $client->lastRequest()->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertTrue($body['withExpectedDelivery']);
    }

    public function testPostalCodeRequestUrl(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"valid":true,"result":"OSLO"}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $resp = $transport->send(new PostalCodeEndpoint('0150', Country::NO));

        self::assertTrue($resp->valid);
        self::assertSame('OSLO', $resp->city);
        $uri = (string) $client->lastRequest()->getUri();
        self::assertStringStartsWith('https://api.bring.com/shippingguide/api/postalCode.json', $uri);
        self::assertStringContainsString('pnr=0150', $uri);
        self::assertStringContainsString('country=NO', $uri);
        $accept = $client->lastRequest()->getHeaderLine('Accept');
        self::assertSame('application/json', $accept);
    }

    public function testTrackingApiUsesUpdatedV2Url(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"consignmentSet":[]}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $transport->send(new \Bring\Api\Endpoint\Tracking\TrackEndpoint('TESTPACKAGE'));

        $uri = (string) $client->lastRequest()->getUri();
        self::assertStringStartsWith('https://api.bring.com/tracking/api/v2/tracking.json?', $uri);
        self::assertStringContainsString('q=TESTPACKAGE', $uri);
    }

    public function testEnsureMethodAndAcceptOnRequest(): void
    {
        $client = new RecordingClient([new Response(200, [], '{}')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $transport->send(new PostalCodeEndpoint('0150'));
        $req = $client->lastRequest();
        self::assertInstanceOf(RequestInterface::class, $req);
        self::assertSame('GET', $req->getMethod());
    }

    public function testInvalidJsonBodyRaisesABringException(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'text/html'], '<html>gateway</html>')]);
        $transport = new Transport($client, $this->factory, $this->factory, $this->factory, new NullAuthorization());

        $this->expectException(UnexpectedResponseException::class);
        $transport->send(new PriceEndpoint(new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '0150',
            toCountry: Country::NO,
            toPostalCode: '5003',
            packages: [['weightInGrams' => 1000]],
            products: [Product::PICKUP_PARCEL],
        )));
    }

    public function testBookingWithoutClientUrlFailsBeforeSending(): void
    {
        $client = new RecordingClient([new Response(200, [], '{}')]);
        $transport = new Transport(
            $client,
            $this->factory,
            $this->factory,
            $this->factory,
            new HeaderAuthorization(new Credentials('me@example.com', 'k')),
        );

        try {
            $transport->send(new BookEndpoint(self::bookingRequest()));
            self::fail('expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('X-Bring-Client-URL', $e->getMessage());
        }
        self::assertSame([], $client->requests);
    }
}
