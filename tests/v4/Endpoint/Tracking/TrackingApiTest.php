<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Tracking;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Tracking\SignatureEndpoint;
use Bring\Api\Endpoint\Tracking\TrackedEvent;
use Bring\Api\Endpoint\Tracking\TrackingApi;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TrackingApi::class)]
#[CoversClass(SignatureEndpoint::class)]
#[CoversClass(TrackedEvent::class)]
final class TrackingApiTest extends TestCase
{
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
        self::assertSame('OSLO', $package->events[1]->city);
        self::assertSame('NO', $package->events[1]->countryCode);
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

    public function testEmptyLinkToImageMeansNoSignature(): void
    {
        $event = TrackedEvent::fromArray(['recipientSignature' => ['name' => '', 'linkToImage' => '']]);

        self::assertNull($event->signatureLink);
        self::assertNull($event->recipientSignatureName);
    }

    public function testSignatureFetchesPngBytesFromSignatureLinkPath(): void
    {
        $png = "\x89PNG\r\n\x1a\nFAKEBYTES";
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'image/png'], $png)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $bytes = $api->tracking()->signature(
            'api/signatur.png?kollinummer=370123456789&dateTimeIso=2026-05-27T10:15:00%2B02:00',
        );

        self::assertSame($png, $bytes);
        $uri = (string) $client->lastRequest()->getUri();
        self::assertSame(
            'https://www.mybring.com/tracking/api/signatur.png?kollinummer=370123456789&dateTimeIso=2026-05-27T10:15:00%2B02:00',
            $uri,
            'the signatureLink path must be appended verbatim — its query string is part of the contract',
        );
        self::assertSame('image/png', $client->lastRequest()->getHeaderLine('Accept'));
    }

    public function testSignatureUrlReturnsFullUrlWithoutFetching(): void
    {
        $client = new RecordingClient([]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $url = $api->tracking()->signatureUrl(
            'api/signatur.png?kollinummer=370123456789&dateTimeIso=2026-05-27T10:15:00%2B02:00',
        );

        self::assertSame(
            'https://www.mybring.com/tracking/api/signatur.png?kollinummer=370123456789&dateTimeIso=2026-05-27T10:15:00%2B02:00',
            $url,
        );
        self::assertCount(0, $client->requests, 'signatureUrl() must not perform an HTTP request');
    }

    public function testSignatureUrlNormalisesLeadingSlash(): void
    {
        $client = new RecordingClient([]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        // Bring sometimes returns the path with a leading slash, sometimes without.
        $with = $api->tracking()->signatureUrl('/api/signatur.png?kollinummer=1');
        $without = $api->tracking()->signatureUrl('api/signatur.png?kollinummer=1');

        self::assertSame($with, $without);
    }

    public function testSignatureRejectsEmptyPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SignatureEndpoint('');
    }

    private static function fixtureResponse(string $name, int $status = 200): Response
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($body);

        return new Response($status, ['Content-Type' => 'application/json'], $body);
    }
}
