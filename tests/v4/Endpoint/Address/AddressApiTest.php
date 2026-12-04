<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Address;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Address\AddressApi;
use Bring\Api\Endpoint\Address\PostalCodeDetails;
use Bring\Api\Endpoint\Address\PostalCodeFilter;
use Bring\Api\Endpoint\Address\PostalCodeLookupResponse;
use Bring\Api\Endpoint\Address\PostalCodeType;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AddressApi::class)]
#[CoversClass(PostalCodeLookupResponse::class)]
#[CoversClass(PostalCodeDetails::class)]
final class AddressApiTest extends TestCase
{
    // Example "Postal Code" of GET /api/{country-code}/postal-codes/{postal-code}.
    private const POSTAL_CODE = <<<'JSON'
        {"postal_codes":[{"postal_code":"1555","city":"Son","municipalityId":"3019","municipality":"Vestby",
        "county":"Viken","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"}]}
        JSON;

    // Example "Multiple cities in same postal code".
    private const MULTIPLE_CITIES = <<<'JSON'
        {"postal_codes":[
        {"postal_code":"01067","city":"Dresden innere altstadt","municipalityId":"3019","county":"Sachsen","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"01067","city":"Dresden","municipalityId":"3019","county":"Sachsen","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"01067","city":"Dresden friedrichstadt","municipalityId":"3019","county":"Sachsen","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"}]}
        JSON;

    // Example "Dutch postal code".
    private const DUTCH = <<<'JSON'
        {"postal_codes":[{"postal_code":"6101","city":"Echt","municipality":"Echt-Susteren","county":"Limburg","po_box":false,
        "postal_code_variations":["6101AA","6101AB","6101AC","6101AD","6101AE","6101AG","6101AH","6101AJ"],"postal_code_type":"UNKNOWN"}]}
        JSON;

    // Example "Postal codes matching query" of GET /api/{country-code}/postal-codes/suggestions.
    private const SUGGESTIONS = <<<'JSON'
        {"navigation":{"total_hits":2,"self":"https://api.bring.com/address/api/no/postal-codes/suggestions?q=son&page=1"},
        "postal_codes":[
        {"postal_code":"1555","city":"Son","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"1556","city":"Son","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":true,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"}]}
        JSON;

    // Example "Postal codes with county and municipality" of GET /api/{country-code}/postal-codes.
    private const POSTAL_CODES_BY_MUNICIPALITY = <<<'JSON'
        {"navigation":{"total_hits":4,"self":"https://api.bring.com/address/api/no/postal-codes?county=viken&municipality=vestby&page=1"},
        "postal_codes":[
        {"postal_code":"1555","city":"Son","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"1556","city":"Son","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":true,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"1540","city":"Hølen","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"},
        {"postal_code":"1545","city":"Hvitsten","municipalityId":"3019","municipality":"Vestby","county":"Viken","po_box":false,"latitude":"59.5237","longitude":"10.6862","postal_code_type":"STREET_ADDRESSES"}]}
        JSON;

    private static function api(RecordingClient $client): ApiClient
    {
        return ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);
    }

    private static function json(string $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], $body);
    }

    public function testPostalCodeLookupParsesPostalCodeList(): void
    {
        $client = new RecordingClient([self::json(self::POSTAL_CODE)]);

        $resp = self::api($client)->address()->postalCode(Country::NO, '1555');

        self::assertSame('https://api.bring.com/address/api/no/postal-codes/1555', (string) $client->lastRequest()->getUri());
        self::assertSame('1555', $resp->postalCode);
        self::assertSame('Son', $resp->city);
        self::assertSame('Vestby', $resp->municipality);
        self::assertSame('Viken', $resp->county);
        self::assertSame('STREET_ADDRESSES', $resp->postalCodeType);
        self::assertCount(1, $resp->postalCodes);

        $first = $resp->first();
        self::assertNotNull($first);
        self::assertSame('3019', $first->municipalityId);
        self::assertSame(59.5237, $first->latitude);
        self::assertSame(10.6862, $first->longitude);
        self::assertNull($first->streetAddressLatitude);
        self::assertSame(PostalCodeType::STREET_ADDRESSES, $first->type());
        self::assertFalse($first->poBox);
    }

    public function testPostalCodeLookupKeepsEveryCity(): void
    {
        $client = new RecordingClient([self::json(self::MULTIPLE_CITIES)]);

        $resp = self::api($client)->address()->postalCode(Country::DE, '01067');

        self::assertSame('https://api.bring.com/address/api/de/postal-codes/01067', (string) $client->lastRequest()->getUri());
        self::assertCount(3, $resp->postalCodes);
        self::assertSame('Dresden innere altstadt', $resp->city);
        self::assertSame(['Dresden innere altstadt', 'Dresden', 'Dresden friedrichstadt'], $resp->cities());
        self::assertNull($resp->municipality);
    }

    public function testPostalCodeLookupExposesDutchVariations(): void
    {
        $client = new RecordingClient([self::json(self::DUTCH)]);

        $resp = self::api($client)->address()->postalCode(Country::NL, '6101');

        $first = $resp->first();
        self::assertNotNull($first);
        self::assertSame('Echt', $first->city);
        self::assertCount(8, $first->postalCodeVariations);
        self::assertSame('6101AA', $first->postalCodeVariations[0]);
        self::assertSame(PostalCodeType::UNKNOWN, $first->type());
        self::assertNull($first->latitude);
    }

    public function testPostalCodeLookupWithEmptyListHasNoFirst(): void
    {
        $client = new RecordingClient([self::json('{"postal_codes":[]}')]);

        $resp = self::api($client)->address()->postalCode(Country::NO, '0000');

        self::assertNull($resp->first());
        self::assertSame('', $resp->city);
        self::assertSame([], $resp->cities());
    }

    public function testPostalCodesListsMatchesWithNavigation(): void
    {
        $client = new RecordingClient([self::json(self::POSTAL_CODES_BY_MUNICIPALITY)]);

        $resp = self::api($client)->address()->postalCodes(Country::NO, new PostalCodeFilter(county: 'viken', municipality: 'vestby'));

        self::assertSame(
            'https://api.bring.com/address/api/no/postal-codes?county=viken&municipality=vestby',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(4, $resp->postalCodes);
        self::assertSame(['1555', '1556', '1540', '1545'], array_map(static fn (PostalCodeDetails $p): string => $p->postalCode, $resp->postalCodes));
        self::assertSame('Hølen', $resp->postalCodes[2]->city);
        self::assertSame(4, $resp->navigation?->totalHits);
    }

    public function testPostalCodesWithoutFilterAndWithEveryFilter(): void
    {
        $client = new RecordingClient([self::json('{"postal_codes":[]}'), self::json('{"postal_codes":[]}')]);
        $api = self::api($client);

        $api->address()->postalCodes(Country::DK);
        $api->address()->postalCodes(Country::NO, new PostalCodeFilter(
            postalCode: '1555',
            city: 'Son',
            county: 'Viken',
            municipality: 'Vestby',
            postalCodeType: PostalCodeType::PO_BOX,
            page: 2,
            limit: 20,
        ));

        self::assertSame('https://api.bring.com/address/api/dk/postal-codes', (string) $client->requests[0]->getUri());
        self::assertSame(
            'postal_code=1555&city=Son&county=Viken&municipality=Vestby&postal_code_type=PO_BOX&page=2&limit=20',
            $client->requests[1]->getUri()->getQuery(),
        );
    }

    public function testPostalCodeFilterRejectsUnknownType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PostalCodeFilter(postalCodeType: PostalCodeType::UNKNOWN);
    }

    public function testMailboxDeliveryDates(): void
    {
        // Example "Mailbox delivery dates".
        $client = new RecordingClient([self::json('{"delivery_dates":["2023-02-06","2023-02-08","2023-02-10","2023-02-14","2023-02-16","2023-02-20"]}')]);

        $resp = self::api($client)->address()->mailboxDeliveryDates(Country::NO, '1555');

        self::assertSame(
            'https://api.bring.com/address/api/NO/postal-codes/1555/mailbox-delivery-dates',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(6, $resp->deliveryDates);
        self::assertSame('2023-02-06', $resp->deliveryDates[0]->format('Y-m-d'));
    }

    public function testMailboxDeliveryDatesSendsFromDateAndLookAhead(): void
    {
        $client = new RecordingClient([self::json('{"delivery_dates":[]}')]);

        self::api($client)->address()->mailboxDeliveryDates(Country::NO, '1555', new \DateTimeImmutable('2027-03-23 15:00'), 7);

        self::assertSame('from_date=2027-03-23&look_ahead_days=7', $client->lastRequest()->getUri()->getQuery());
    }

    public function testSuggestionsSendsQParameter(): void
    {
        $client = new RecordingClient([self::json(self::SUGGESTIONS)]);

        $resp = self::api($client)->address()->suggestions(Country::NO, 'son');

        self::assertSame(
            'https://api.bring.com/address/api/no/postal-codes/suggestions?q=son',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertCount(2, $resp->matches);
        self::assertSame('1555', $resp->matches[0]->postalCode);
        self::assertTrue($resp->matches[1]->poBox);
        self::assertNotNull($resp->navigation);
        self::assertSame(2, $resp->navigation->totalHits);
        self::assertSame('https://api.bring.com/address/api/no/postal-codes/suggestions?q=son&page=1', $resp->navigation->self);
        self::assertFalse($resp->navigation->hasNext());
    }

    public function testSuggestionsSendsPageAndLimit(): void
    {
        $client = new RecordingClient([self::json(self::SUGGESTIONS)]);

        self::api($client)->address()->suggestions(Country::NO, 'son', page: 2, limit: 10);

        self::assertSame('q=son&page=2&limit=10', $client->lastRequest()->getUri()->getQuery());
    }
}
