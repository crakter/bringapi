<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\PickupPoint;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\PickupPoint\Capability;
use Bring\Api\Endpoint\PickupPoint\OpeningHoursSearchType;
use Bring\Api\Endpoint\PickupPoint\PickupPoint;
use Bring\Api\Endpoint\PickupPoint\PickupPointApi;
use Bring\Api\Endpoint\PickupPoint\PickupPointSearchOptions;
use Bring\Api\Endpoint\PickupPoint\PickupPointType;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PickupPointApi::class)]
#[CoversClass(PickupPoint::class)]
final class PickupPointApiTest extends TestCase
{
    public function testAllByCountryHitsCorrectUrl(): void
    {
        // The spec's "All Pickuppoint" example is the same single locker as by-id.json.
        $client = new RecordingClient([new Response(200, [], self::fixture('by-id.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->pickupPoint()->all(Country::NO);

        self::assertSame(
            'https://api.bring.com/pickuppoint/api/pickuppoint/NO/all',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(1, $resp->pickupPoints);
        $pp = $resp->pickupPoints[0];
        self::assertSame('111755', $pp->id);
        self::assertSame('Pakkeboks KIWI Lervig Brygge', $pp->name);
        self::assertSame('STAVANGER', $pp->city);
        self::assertSame(58.965419182506565, $pp->latitude);
        self::assertSame(5.761571676696005, $pp->longitude);
    }

    public function testPickupPointExposesDocumentedFields(): void
    {
        $client = new RecordingClient([new Response(200, [], self::fixture('by-id.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $pp = $api->pickupPoint()->byId(Country::NO, '111755')->pickupPoint;

        self::assertNotNull($pp);
        self::assertSame('111755', $pp->unitId);
        self::assertSame('VARGVEIEN 16 A', $pp->address);
        self::assertSame('VARGVEIEN 16 A', $pp->visitingAddress);
        self::assertSame('4014', $pp->visitingPostalCode);
        self::assertSame('STAVANGER', $pp->visitingCity);
        self::assertSame('BREIVIKVEIEN 29 D', $pp->raw['address']);
        self::assertSame('ROGALAND', $pp->county);
        self::assertSame('STAVANGER', $pp->municipality);
        self::assertSame('37', $pp->type);
        self::assertSame('LOCKER', $pp->pickupPointType);
        self::assertSame(PickupPointType::LOCKER, $pp->pickupPointType());
        self::assertTrue($pp->isLocker());
        self::assertSame('Mon - Sun: 0000-2359', $pp->openingHoursEnglish);
        self::assertSame('1036', $pp->additionalServiceCode);
        self::assertNull($pp->distanceInKm, 'Bring sends "" for id lookups');
        self::assertNull($pp->status);
        self::assertSame([], $pp->capabilities);
        self::assertFalse($pp->hasCapability(Capability::PARCEL_LOCKER));

        self::assertNotNull($pp->maxParcelDimensions);
        self::assertSame(60.0, $pp->maxParcelDimensions->length);
        self::assertSame(20.0, $pp->maxParcelDimensions->width);
        self::assertSame(40.0, $pp->maxParcelDimensions->height);

        self::assertCount(7, $pp->openingHours);
        self::assertSame('MONDAY', $pp->openingHours[0]->day);
        self::assertSame('0000', $pp->openingHours[0]->opening);
        self::assertSame('2359', $pp->openingHours[0]->closing);
        $sunday = $pp->openingHoursOn(new \DateTimeImmutable('2024-12-01'));
        self::assertNotNull($sunday);
        self::assertSame('SUNDAY', $sunday->day);
        self::assertNull($pp->openingHoursToday);
    }

    public function testCapabilitiesAcceptListOrString(): void
    {
        // The examples send a (empty) list; the schema types the field as a string.
        $list = PickupPoint::fromArray(['id' => '1', 'capabilities' => ['PARCEL_LOCKER', 'PIN_PAD']]);
        $string = PickupPoint::fromArray(['id' => '1', 'capabilities' => 'LOCATED_INDOORS']);

        self::assertTrue($list->hasCapability(Capability::PIN_PAD));
        self::assertFalse($list->hasCapability(Capability::LQ));
        self::assertSame(['LOCATED_INDOORS'], $string->capabilities);
    }

    public function testPickupPointReadsDrivingDistance(): void
    {
        $client = new RecordingClient([new Response(200, [], self::fixture('by-postal-code-and-street.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->pickupPoint()->byPostalCode(Country::DK, '1950');

        self::assertCount(10, $resp->pickupPoints);
        $second = $resp->pickupPoints[1];
        self::assertSame('Spilhuset', $second->name);
        self::assertSame(0.5, $second->distanceInKm);
        self::assertSame('DRIVING_DISTANCE', $second->distanceType);
        self::assertSame(2, $second->durationInMinutes);
        self::assertNotNull($second->routeMapsLink);
        self::assertNull($second->maxParcelDimensions);
        self::assertSame('0900', $second->openingHoursOn('sunday')?->opening);
        self::assertNull($resp->pickupPoints[0]->openingHoursOn('SUNDAY'), 'Cykelbutikken has no Sunday entry');
    }

    public function testByLocationFormatsCoordinates(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupPoint":[]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->pickupPoint()->byLocation(Country::SE, 59.331, 18.064);

        $uri = (string) $client->lastRequest()->getUri();
        self::assertSame('https://api.bring.com/pickuppoint/api/pickuppoint/SE/location/59.331,18.064', $uri);
    }

    public function testUrlsHaveNoDeprecatedJsonSuffix(): void
    {
        // Path suffix content negotiation (.json/.xml) is deprecated since
        // 19 June 2026; the format is chosen by the Accept header instead.
        $client = new RecordingClient([
            new Response(200, [], '{"pickupPoint":[]}'),
            new Response(200, [], '{"pickupPoint":[]}'),
        ]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->pickupPoint()->byPostalCode(Country::NO, '0174');
        $api->pickupPoint()->byId(Country::NO, '111755');

        self::assertSame(
            'https://api.bring.com/pickuppoint/api/pickuppoint/NO/postalCode/0174',
            (string) $client->requests[0]->getUri(),
        );
        self::assertSame(
            'https://api.bring.com/pickuppoint/api/pickuppoint/NO/id/111755',
            (string) $client->requests[1]->getUri(),
        );
        foreach ($client->requests as $request) {
            self::assertSame('application/json', $request->getHeaderLine('Accept'));
        }
    }

    public function testByIdReadsFirstEntryOfPickupPointList(): void
    {
        $client = new RecordingClient([new Response(200, [], self::fixture('by-id.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->pickupPoint()->byId(Country::NO, '111755');

        self::assertNotNull($resp->pickupPoint);
        self::assertSame('111755', $resp->pickupPoint->id);
        self::assertSame('Pakkeboks KIWI Lervig Brygge', $resp->pickupPoint->name);
    }

    public function testDefaultByPostalCode(): void
    {
        // The spec's "Default Pickuppoint" example is identical to by-id.json.
        $client = new RecordingClient([new Response(200, [], self::fixture('by-id.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->pickupPoint()->defaultByPostalCode(Country::NO, '4014', Country::NO);

        self::assertSame(
            'https://api.bring.com/pickuppoint/api/pickuppoint/NO/postalCode/4014/default?requestCountryCode=NO',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertSame('111755', $resp->pickupPoint?->id);
    }

    public function testSearchOptionsBecomeQueryParameters(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupPoint":[]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->pickupPoint()->byPostalCode(Country::NO, '0120', new PickupPointSearchOptions(
            street: 'Dronningens gate',
            streetNumber: '30',
            openingHoursSearchType: OpeningHoursSearchType::MONDAY,
            openOnOrBefore: '1700',
            openOnOrAfter: '0800',
            searchForText: 'dronningens gate 30',
            pickupPointType: PickupPointType::MANNED,
            numberOfResponses: 15,
            capabilities: [Capability::LOCATED_INDOORS, Capability::PARCEL_LOCKER],
            requestCountryCode: Country::NO,
        ));

        $uri = $client->lastRequest()->getUri();
        self::assertSame('/pickuppoint/api/pickuppoint/NO/postalCode/0120', $uri->getPath());
        self::assertSame(
            'street=Dronningens%20gate&streetNumber=30&openingHoursSearchType=MONDAY&openOnOrBefore=1700'
            . '&openOnOrAfter=0800&searchForText=dronningens%20gate%2030&pickupPointType=manned'
            . '&requestCountryCode=NO&numberOfResponses=15&capabilities=LOCATED_INDOORS&capabilities=PARCEL_LOCKER',
            $uri->getQuery(),
        );
    }

    public function testByLocationTakesSearchOptions(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupPoint":[]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->pickupPoint()->byLocation(Country::NO, 59.1225, 11.297, new PickupPointSearchOptions(numberOfResponses: 3));

        self::assertSame(
            'https://api.bring.com/pickuppoint/api/pickuppoint/NO/location/59.1225,11.297?numberOfResponses=3',
            (string) $client->lastRequest()->getUri(),
        );
    }

    public function testListExposesAttribution(): void
    {
        $body = '{"pickupPoint":[],"attribution":{"text":"© OpenStreetMap contributors","url":"https://www.openstreetmap.org/copyright"}}';
        $client = new RecordingClient([new Response(200, [], $body)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->pickupPoint()->byPostalCode(Country::NO, '0120');

        self::assertNotNull($resp->attribution);
        self::assertSame('© OpenStreetMap contributors', $resp->attribution->text);
        self::assertSame('https://www.openstreetmap.org/copyright', $resp->attribution->url);
        self::assertSame('https://api.bring.com/pickuppoint/api/pickuppoint/NO/postalCode/0120', (string) $client->lastRequest()->getUri());
    }

    public function testListWithoutAttribution(): void
    {
        $client = new RecordingClient([new Response(200, [], self::fixture('by-postal-code-and-street.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        self::assertNull($api->pickupPoint()->byPostalCode(Country::DK, '1950')->attribution);
    }

    public function testAllAndByIdSendRequestCountryCode(): void
    {
        $client = new RecordingClient([
            new Response(200, [], '{"pickupPoint":[]}'),
            new Response(200, [], '{"pickupPoint":[]}'),
        ]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->pickupPoint()->all(Country::NO, Country::SE);
        $api->pickupPoint()->byId(Country::NO, '111755', Country::SE);

        self::assertSame('requestCountryCode=SE', $client->requests[0]->getUri()->getQuery());
        self::assertSame('requestCountryCode=SE', $client->requests[1]->getUri()->getQuery());
    }

    public function testInvalidOpeningTimeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PickupPointSearchOptions(openOnOrAfter: '8:00');
    }

    public function testByIdWithEmptyListHasNoPickupPoint(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupPoint":[]}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        self::assertNull($api->pickupPoint()->byId(Country::NO, '1')->pickupPoint);
    }

    private static function fixture(string $name): string
    {
        $body = file_get_contents(__DIR__ . '/fixtures/' . $name);
        self::assertIsString($body);

        return $body;
    }

    public function testUnsupportedCountryRejected(): void
    {
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), new RecordingClient([]));

        $this->expectException(InvalidArgumentException::class);
        $api->pickupPoint()->all(Country::DE);
    }
}
