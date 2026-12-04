<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Address;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Address\AddressApi;
use Bring\Api\Endpoint\Address\AddressDetails;
use Bring\Api\Endpoint\Address\AddressQuery;
use Bring\Api\Endpoint\Address\AddressType;
use Bring\Api\Enum\Country;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Address API address endpoints; fixtures are the spec's examples. */
#[CoversClass(AddressApi::class)]
#[CoversClass(AddressDetails::class)]
#[CoversClass(AddressQuery::class)]
final class AddressLookupTest extends TestCase
{
    // Example "Addresses".
    private const ADDRESSES = <<<'JSON'
        {"navigation":{"total_hits":2,"self":"https://api.bring.com/address/api/no/addresses?street_or_place=kol%C3%A5sveien&address_type=street&postal_code=1555&city=Son&page=1"},
        "addresses":[
        {"address_id":"1817301","street_name":"Kolåsveien","house_number":9,"postal_code":"1555","city":"Son","county":"Viken","municipality":"Vestby","municipality_number":"3216","type":"STREET","coordinate":{"latitude":"60.0000","longitude":"5.0000"}},
        {"address_id":"1817302","street_name":"Kolåsveien","house_number":10,"postal_code":"1555","city":"Son","county":"Viken","municipality":"Vestby","municipality_number":"3216","type":"STREET","coordinate":{"latitude":"60.0000","longitude":"5.0000"}}]}
        JSON;

    // Example "Post office box address".
    private const PO_BOX_ADDRESS = <<<'JSON'
        {"address_id":"61899","po_box_number":506,"po_box_facility":"Sentrum","postal_code":"0105","city":"Oslo","county":"Oslo",
        "municipality":"Oslo","municipality_number":"0301","type":"PO_BOX","coordinate":{"latitude":"60.00012","longitude":"5.0033"}}
        JSON;

    // Example "Place address".
    private const PLACE_ADDRESS = <<<'JSON'
        {"address_id":"3419922","place":"Stormo","postal_code":"8230","city":"Sulitjelma","county":"Nordland","municipality":"Fauske",
        "municipality_number":"1841","type":"PLACE","coordinate":{"latitude":"60.0000","longitude":"5.0000"}}
        JSON;

    private static function api(RecordingClient $client): ApiClient
    {
        return ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);
    }

    private static function json(string $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], $body);
    }

    public function testAddressesSendsQueryAndParsesList(): void
    {
        $client = new RecordingClient([self::json(self::ADDRESSES)]);

        $resp = self::api($client)->address()->addresses(Country::NO, new AddressQuery(
            addressType: AddressType::STREET,
            streetOrPlace: 'kolåsveien',
            postalCode: '1555',
            city: 'Son',
        ), page: 1);

        self::assertSame(
            'https://api.bring.com/address/api/no/addresses?street_or_place=kol%C3%A5sveien&address_type=street&postal_code=1555&city=Son&page=1',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(2, $resp->addresses);
        self::assertSame(2, $resp->navigation?->totalHits);

        $first = $resp->addresses[0];
        self::assertSame('1817301', $first->addressId);
        self::assertSame('Kolåsveien', $first->streetName);
        self::assertSame(9, $first->houseNumber);
        self::assertNull($first->letter);
        self::assertSame('3216', $first->municipalityNumber);
        self::assertSame(AddressType::STREET, $first->addressType());
        self::assertSame(60.0, $first->latitude);
        self::assertSame(5.0, $first->longitude);
    }

    public function testAddressQuerySendsEveryField(): void
    {
        $query = new AddressQuery(
            addressType: AddressType::PO_BOX,
            streetOrPlace: 'x',
            streetNumber: 9,
            letter: 'B',
            postalCode: '0105',
            city: 'Oslo',
            poBoxNumber: 506,
            poBoxFacility: 'Sentrum',
        );

        self::assertSame([
            'street_or_place' => 'x',
            'address_type' => 'po_box',
            'po_box_number' => 506,
            'po_box_facility' => 'Sentrum',
            'postal_code' => '0105',
            'city' => 'Oslo',
            'street_number' => 9,
            'letter' => 'B',
        ], $query->toQuery());
        self::assertSame('postal_place', AddressType::POSTAL_PLACE->queryValue());
    }

    public function testAddressSuggestions(): void
    {
        $client = new RecordingClient([self::json(self::ADDRESSES)]);

        $resp = self::api($client)->address()->addressSuggestions(Country::NO, 'kolåsveien 9', limit: 5);

        self::assertSame(
            'https://api.bring.com/address/api/no/addresses/suggestions?q=kol%C3%A5sveien%209&limit=5',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(2, $resp->addresses);
    }

    public function testAddressByIdParsesPoBoxAddress(): void
    {
        $client = new RecordingClient([self::json(self::PO_BOX_ADDRESS)]);

        $address = self::api($client)->address()->addressById(Country::NO, '61899');

        self::assertSame('https://api.bring.com/address/api/no/addresses/61899', (string) $client->lastRequest()->getUri());
        self::assertSame(506, $address->poBoxNumber);
        self::assertSame('Sentrum', $address->poBoxFacility);
        self::assertSame(AddressType::PO_BOX, $address->addressType());
        self::assertSame(60.00012, $address->latitude);
        self::assertNull($address->streetName);
    }

    public function testAddressByIdParsesPlaceAddress(): void
    {
        $client = new RecordingClient([self::json(self::PLACE_ADDRESS)]);

        $address = self::api($client)->address()->addressById(Country::NO, '3419922');

        self::assertSame('Stormo', $address->place);
        self::assertSame('Sulitjelma', $address->city);
        self::assertSame(AddressType::PLACE, $address->addressType());
    }
}
