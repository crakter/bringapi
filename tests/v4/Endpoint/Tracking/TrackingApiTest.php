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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TrackingApi::class)]
#[CoversClass(SignatureEndpoint::class)]
#[CoversClass(TrackedEvent::class)]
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
        $body = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($body);

        return new Response($status, ['Content-Type' => 'application/json'], $body);
    }
}
