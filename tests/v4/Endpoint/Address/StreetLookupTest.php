<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Address;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Address\AddressApi;
use Bring\Api\Endpoint\Address\AddressType;
use Bring\Api\Endpoint\Address\StreetNumbersResponse;
use Bring\Api\Endpoint\Address\StreetOrPlace;
use Bring\Api\Enum\Country;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Address API street/place endpoints; fixtures are the spec's examples. */
#[CoversClass(AddressApi::class)]
#[CoversClass(StreetOrPlace::class)]
#[CoversClass(StreetNumbersResponse::class)]
final class StreetLookupTest extends TestCase
{
    // Example "Streets and places".
    private const STREETS_AND_PLACES = <<<'JSON'
        {"navigation":{"total_hits":2,"self":"https://api.bring.com/address/api/no/suggestions?page=1"},
        "streets_and_places":[
        {"id":"NO-0301-11704","name":"Falsens gate","postal_code":"0556","city":"Oslo","county":"Oslo","type":"STREET"},
        {"id":"3419922","name":"Stormo","postal_code":"8230","city":"Sulitjelma","county":"Nordland","type":"PLACE"}]}
        JSON;

    // Example "Street numbers".
    private const STREET_NUMBERS = <<<'JSON'
        {"navigation":{"total_hits":4,"self":"https://api.bring.com/address/api/no/streets/NO-3019-04900/numbers&page=1"},
        "street_name":"Kolåsveien","street_numbers":[
        {"number":1,"formatted_number":"1","address_id":"1817301"},
        {"number":1,"letter":"A","formatted_number":"1A","address_id":"1817302"},
        {"number":1,"letter":"B","formatted_number":"1B","address_id":"1817303"},
        {"number":2,"formatted_number":"2","address_id":"1817304"}]}
        JSON;

    private static function api(RecordingClient $client): ApiClient
    {
        return ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);
    }

    private static function json(string $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], $body);
    }

    public function testStreetOrPlaceSuggestions(): void
    {
        $client = new RecordingClient([self::json(self::STREETS_AND_PLACES)]);

        $resp = self::api($client)->address()->streetOrPlaceSuggestions(Country::NO, 'storgata, son', page: 1, limit: 10);

        self::assertSame(
            'https://api.bring.com/address/api/no/suggestions?q=storgata%2C%20son&page=1&limit=10',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(2, $resp->streetsAndPlaces);
        self::assertSame('NO-0301-11704', $resp->streetsAndPlaces[0]->id);
        self::assertSame('Falsens gate', $resp->streetsAndPlaces[0]->name);
        self::assertSame(AddressType::STREET, $resp->streetsAndPlaces[0]->addressType());
        self::assertSame(AddressType::PLACE, $resp->streetsAndPlaces[1]->addressType());
        self::assertSame(2, $resp->navigation?->totalHits);
    }

    public function testStreetById(): void
    {
        // Example "Street".
        $client = new RecordingClient([self::json('{"id":"NO-0301-11704","name":"Falsens gate","postal_code":"0556","city":"Oslo","county":"Oslo","type":"STREET"}')]);

        $street = self::api($client)->address()->street(Country::NO, 'NO-0301-11704');

        self::assertSame('https://api.bring.com/address/api/no/streets/NO-0301-11704', (string) $client->lastRequest()->getUri());
        self::assertSame('Falsens gate', $street->name);
        self::assertSame('0556', $street->postalCode);
    }

    public function testStreetNumbers(): void
    {
        $client = new RecordingClient([self::json(self::STREET_NUMBERS)]);

        $resp = self::api($client)->address()->streetNumbers(Country::NO, 'NO-3019-04900', limit: 100);

        self::assertSame(
            'https://api.bring.com/address/api/no/streets/NO-3019-04900/numbers?limit=100',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertSame('Kolåsveien', $resp->streetName);
        self::assertCount(4, $resp->streetNumbers);
        self::assertSame(1, $resp->streetNumbers[1]->number);
        self::assertSame('A', $resp->streetNumbers[1]->letter);
        self::assertSame('1A', $resp->streetNumbers[1]->formattedNumber);
        self::assertSame('1817302', $resp->streetNumbers[1]->addressId);
        self::assertNull($resp->streetNumbers[0]->letter);
        self::assertSame(4, $resp->navigation?->totalHits);
    }
}
