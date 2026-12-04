<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Tracking;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Tracking\SignatureEndpoint;
use Bring\Api\Endpoint\Tracking\TrackedConsignment;
use Bring\Api\Endpoint\Tracking\TrackedEvent;
use Bring\Api\Endpoint\Tracking\TrackedPackage;
use Bring\Api\Endpoint\Tracking\TrackEndpoint;
use Bring\Api\Endpoint\Tracking\TrackingApi;
use Bring\Api\Endpoint\Tracking\TrackingResponse;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TrackingApi::class)]
#[CoversClass(SignatureEndpoint::class)]
#[CoversClass(TrackedEvent::class)]
#[CoversClass(TrackedConsignment::class)]
#[CoversClass(TrackedPackage::class)]
#[CoversClass(TrackingResponse::class)]
#[CoversClass(TrackEndpoint::class)]
#[CoversClass(TrackingEventStatus::class)]
final class TrackingApiTest extends TestCase
{
    private const LINK = 'api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName';

    public function testTrackParsesTheDocumentedDeliveredExample(): void
    {
        $client = new RecordingClient([self::fixtureResponse('delivered.json')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->tracking()->track('TESTPACKAGEDELIVERED');

        self::assertCount(1, $resp->consignments);
        self::assertSame('SHIPMENTNUMBER', $resp->consignments[0]->consignmentId);
        $package = $resp->consignments[0]->packages[0];
        self::assertSame('TESTPACKAGEDELIVERED', $package->packageNumber);
        self::assertCount(3, $package->events);

        $latest = $resp->latestEvent();
        self::assertNotNull($latest);
        self::assertSame('The shipment has been delivered.', $latest->description);
        self::assertSame('DELIVERED', $latest->status);
        self::assertSame(TrackingEventStatus::DELIVERED, $latest->eventStatus());
        self::assertEquals(new \DateTimeImmutable('2010-09-30T17:45:25+02:00'), $latest->dateIso);
        self::assertSame(TrackingEventStatus::TRANSPORT_TO_RECIPIENT, $package->events[1]->eventStatus());
        self::assertSame(TrackingEventStatus::IN_TRANSIT, $package->events[2]->eventStatus());
        self::assertSame('OSLO', $package->events[1]->city);
        self::assertSame('NO', $package->events[1]->countryCode);
    }

    public function testExposesDisplayAndProductFields(): void
    {
        $resp = TrackingResponse::fromArray(self::fixtureArray('delivered.json'));

        self::assertSame('2', $resp->apiVersion());
        $package = $resp->consignments[0]->packages[0];
        self::assertSame('HOME DELIVERY', $package->productName);
        self::assertSame('1736', $package->productCode);
        self::assertNull($package->estimatedDeliveryDate);
        self::assertSame('30.09.2010', $package->events[0]->displayDate);
        self::assertSame('17.45', $package->events[0]->displayTime);
        self::assertFalse($package->events[0]->insignificant);
        self::assertTrue(TrackedEvent::fromArray(['insignificant' => true])->insignificant);
    }

    public function testExposesTheEstimatedDelivery(): void
    {
        $package = TrackingResponse::fromArray(self::fixtureArray('with-eta.json'))->consignments[0]->packages[0];

        self::assertSame('20.04.2021', $package->estimatedDeliveryDate);
        self::assertSame('08:00', $package->estimatedDeliveryFrom);
        self::assertSame('16:00', $package->estimatedDeliveryTo);
    }

    public function testExposesTheDateOfReturnAtAPickupPoint(): void
    {
        $resp = TrackingResponse::fromArray(self::fixtureArray('waiting-at-pickup-point.json'));
        $package = $resp->consignments[0]->packages[0];

        self::assertSame('TESTPACKAGEATPICKUPPOINT', $package->packageNumber);
        self::assertSame('Package can be collected at pickup point.', $package->statusDescription);
        self::assertSame('01.12.2011', $package->dateOfReturn);
        self::assertNull($package->estimatedDeliveryFrom);
    }

    public function testEventReadsSignatureFromRecipientSignature(): void
    {
        $client = new RecordingClient([self::fixtureResponse('delivered.json')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $events = $api->tracking()->track('TESTPACKAGEDELIVERED')->consignments[0]->packages[0]->events;

        self::assertSame(
            'api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName',
            $events[0]->signatureLink,
        );
        self::assertSame('HOME OWNER', $events[0]->recipientSignatureName);

        // Events without a signature carry {"name": ""} and no linkToImage.
        self::assertNull($events[1]->signatureLink);
        self::assertNull($events[1]->recipientSignatureName);
    }

    public function testUnknownOrMissingStatusMapsToUnknown(): void
    {
        self::assertSame(TrackingEventStatus::UNKNOWN, TrackedEvent::fromArray(['status' => 'SOMETHING_NEW'])->eventStatus());
        self::assertSame(TrackingEventStatus::UNKNOWN, TrackedEvent::fromArray([])->eventStatus());
        self::assertSame('SOMETHING_NEW', TrackedEvent::fromArray(['status' => 'SOMETHING_NEW'])->status);
        self::assertSame(TrackingEventStatus::READY_FOR_PICKUP, TrackingEventStatus::fromApi('ready_for_pickup '));
    }

    public function testEmptyLinkToImageMeansNoSignature(): void
    {
        $event = TrackedEvent::fromArray(['recipientSignature' => ['name' => '', 'linkToImage' => '']]);

        self::assertNull($event->signatureLink);
        self::assertNull($event->recipientSignatureName);
    }

    public function testTrackSendsOnlyTheQueryByDefault(): void
    {
        $client = new RecordingClient([self::fixtureResponse('delivered.json')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->tracking()->track('TESTPACKAGEDELIVERED');

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame(
            'https://api.bring.com/tracking/api/v2/tracking.json?q=TESTPACKAGEDELIVERED',
            (string) $request->getUri(),
        );
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
    }

    public function testTrackSendsLanguageAndExtraInfo(): void
    {
        $client = new RecordingClient([self::fixtureResponse('delivered.json')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->tracking()->track('TESTPACKAGEDELIVERED', Language::NORWEGIAN_BOKMAL, extraInfo: true);

        self::assertSame(
            'q=TESTPACKAGEDELIVERED&lang=no&extraInfo=true',
            $client->lastRequest()->getUri()->getQuery(),
        );
    }

    public function testTrackRejectsALanguageTheTrackingApiDoesNotSupport(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TrackEndpoint('TESTPACKAGEDELIVERED', Language::FINNISH);
    }

    public function testTrackRejectsAnEmptyQuery(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TrackEndpoint(' ');
    }

    /** @return iterable<string, array{string, int, string, ?string}> */
    public static function documentedErrors(): iterable
    {
        yield 'not found' => ['error-unsuccessful.json', 404, 'No shipments found', null];
        yield 'bad request' => ['error-bad-request.json', 400, 'Invalid query', null];
        yield 'too many requests' => [
            'error-too-many-requests.json',
            429,
            'Too many concurrent requests. Please retry after a short delay.',
            'TooManyRequests',
        ];
        yield 'technical error' => [
            'error-unspecified.json',
            500,
            'Error getting track & trace information',
            'ExternalErrorPakker',
        ];
        yield 'service unavailable' => [
            'error-service-unavailable.json',
            503,
            'Server too busy/ Temporarily blocked due to too many invalid requests',
            'TooBusyPakker_TooBusyPakker',
        ];
    }

    #[DataProvider('documentedErrors')]
    public function testErrorEnvelopeInA200ResponseIsRaised(string $fixture, int $code, string $message, ?string $system): void
    {
        $client = new RecordingClient([self::fixtureResponse($fixture)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        try {
            $api->tracking()->track('TESTPACKAGE');
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame($code, $e->getStatusCode(), 'the envelope code, not the HTTP 200');
            self::assertCount(1, $e->getErrors());
            self::assertSame((string) $code, $e->getErrors()[0]->code);
            self::assertSame($message, $e->getErrors()[0]->message);
            self::assertSame($system, $e->getErrors()[0]->type);
            self::assertNotNull($e->getResponse());
            self::assertSame(200, $e->getResponse()->getStatusCode());
        }
    }

    public function testErrorEnvelopeWithErrorStatusIsRaisedByTheTransport(): void
    {
        $client = new RecordingClient([self::fixtureResponse('error-unsuccessful.json', 404)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        try {
            $api->tracking()->track('TESTPACKAGE');
            self::fail('expected a BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertSame('No shipments found', $e->getErrors()[0]->message);
        }
    }

    public function testResponseExposesErrorsNextToConsignments(): void
    {
        $delivered = json_decode(self::fixture('delivered.json'), true, 512, JSON_THROW_ON_ERROR);
        $notFound = json_decode(self::fixture('error-unsuccessful.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($delivered);
        self::assertIsArray($notFound);
        self::assertIsArray($delivered['consignmentSet']);
        self::assertIsArray($notFound['consignmentSet']);
        $mixed = $delivered;
        $mixed['consignmentSet'] = [...$notFound['consignmentSet'], ...$delivered['consignmentSet']];

        $client = new RecordingClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($mixed, JSON_THROW_ON_ERROR)),
        ]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->tracking()->track('TESTPACKAGE');

        self::assertCount(2, $resp->consignments);
        self::assertTrue($resp->hasErrors());
        self::assertFalse($resp->isErrorOnly());
        self::assertTrue($resp->consignments[0]->isError());
        self::assertFalse($resp->consignments[1]->isError());
        self::assertSame('404', $resp->errors()[0]->code);
        self::assertSame('No shipments found', $resp->errors()[0]->message);
        self::assertSame(
            'api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName',
            $resp->latestEvent()?->signatureLink,
            'latestEvent() skips error entries',
        );
    }

    public function testFromArrayKeepsErrorOnlyResponses(): void
    {
        $decoded = json_decode(self::fixture('error-too-many-requests.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        $resp = TrackingResponse::fromArray($decoded);

        self::assertTrue($resp->isErrorOnly());
        $error = $resp->consignments[0]->error;
        self::assertNotNull($error);
        self::assertSame('429', $error->code);
        self::assertSame('TooManyRequests', $error->type);
        self::assertNull($resp->latestEvent());
    }

    public function testSuccessfulResponseHasNoErrors(): void
    {
        $decoded = json_decode(self::fixture('delivered.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        $resp = TrackingResponse::fromArray($decoded);

        self::assertFalse($resp->hasErrors());
        self::assertFalse($resp->isErrorOnly());
        self::assertSame([], $resp->errors());
        self::assertFalse(TrackingResponse::fromArray([])->isErrorOnly());
    }

    public function testSignatureFetchesImageBytesFromRelativeLink(): void
    {
        $png = "\x89PNG\r\n\x1a\nFAKEBYTES";
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'image/png'], $png)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $bytes = $api->tracking()->signature(self::LINK);

        self::assertSame($png, $bytes);
        $request = $client->lastRequest();
        self::assertSame(
            'https://api.bring.com/tracking/' . self::LINK,
            (string) $request->getUri(),
            'the link must be appended verbatim — its query string is part of the contract',
        );
        self::assertSame('GET', $request->getMethod());
        self::assertSame('image/*', $request->getHeaderLine('Accept'));
        self::assertSame('me@example.com', $request->getHeaderLine('X-Mybring-API-Uid'));
    }

    public function testSignatureUrlReturnsFullUrlWithoutFetching(): void
    {
        $client = new RecordingClient([]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $url = $api->tracking()->signatureUrl(self::LINK);

        self::assertSame('https://api.bring.com/tracking/' . self::LINK, $url);
        self::assertCount(0, $client->requests, 'signatureUrl() must not perform an HTTP request');
    }

    public function testSignatureBaseUrlCanBeOverridden(): void
    {
        $client = new RecordingClient([new Response(200, [], 'img')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        self::assertSame(
            'https://www.mybring.com/tracking/' . self::LINK,
            $api->tracking()->signatureUrl(self::LINK, 'https://www.mybring.com/tracking'),
        );
        $api->tracking()->signature(self::LINK, 'https://www.mybring.com/tracking/');
        self::assertSame('https://www.mybring.com/tracking/' . self::LINK, (string) $client->lastRequest()->getUri());
    }

    public function testSignatureUrlNormalisesLeadingSlash(): void
    {
        $client = new RecordingClient([]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $with = $api->tracking()->signatureUrl('/' . self::LINK);
        $without = $api->tracking()->signatureUrl(self::LINK);

        self::assertSame($with, $without);
    }

    public function testAbsoluteBringLinkIsUsedAsIs(): void
    {
        $absolute = 'https://www.mybring.com/tracking/' . self::LINK;

        self::assertSame($absolute, (new SignatureEndpoint($absolute))->url());
    }

    #[DataProvider('foreignLinks')]
    public function testAbsoluteLinkOutsideBringIsRejected(string $link): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SignatureEndpoint($link);
    }

    /** @return iterable<string, array{string}> */
    public static function foreignLinks(): iterable
    {
        yield 'other host' => ['https://example.com/api/parcel-hub/signature?x=1'];
        yield 'look-alike host' => ['https://evilbring.com/signature'];
        yield 'plain http' => ['http://api.bring.com/tracking/api/parcel-hub/signature'];
        yield 'userinfo' => ['https://user@api.bring.com/tracking/x'];
    }

    public function testSignatureRejectsEmptyPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SignatureEndpoint('');
    }

    private static function fixtureResponse(string $name, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], self::fixture($name));
    }

    /** @return array<mixed, mixed> */
    private static function fixtureArray(string $name): array
    {
        $decoded = json_decode(self::fixture($name), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    private static function fixture(string $name): string
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($body);

        return $body;
    }
}
