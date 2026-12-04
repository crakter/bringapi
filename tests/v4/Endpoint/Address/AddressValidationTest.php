<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Address;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Address\AddressApi;
use Bring\Api\Endpoint\Address\AddressQuery;
use Bring\Api\Endpoint\Address\AddressType;
use Bring\Api\Endpoint\Address\AddressValidationResult;
use Bring\Api\Enum\Country;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** GET /api/{country-code}/validation; fixtures are the spec's examples. */
#[CoversClass(AddressApi::class)]
#[CoversClass(AddressValidationResult::class)]
final class AddressValidationTest extends TestCase
{
    // Example "Valid address".
    private const VALID = <<<'JSON'
        {"valid":true,"match":{"address_id":"1817301","street_name":"Kolåsveien","house_number":9,"postal_code":"1555","city":"Son",
        "county":"Viken","municipality":"Vestby","municipality_number":"3216","type":"STREET","coordinate":{"latitude":"60.0000","longitude":"5.0000"}}}
        JSON;

    // Example "Invalid street name".
    private const INVALID_STREET = <<<'JSON'
        {"valid":false,"reasons":[{"code":"STREET_NAME_DOES_NOT_EXIST","description":"Requested street name not found"}],
        "suggestions":[{"address_id":"1817301","street_name":"Kolåsveien","house_number":9,"postal_code":"1555","city":"Son","county":"Viken",
        "municipality":"Vestby","municipality_number":"3216","type":"STREET","coordinate":{"latitude":"60.0000","longitude":"5.0000"}}]}
        JSON;

    // Example "Address and suggestions not found".
    private const NOT_FOUND = <<<'JSON'
        {"valid":false,"reasons":[{"code":"ADDRESS_NOT_FOUND","description":"No matching address found, and no alternative suggestions available"}]}
        JSON;

    private static function api(RecordingClient $client): ApiClient
    {
        return ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);
    }

    private static function json(string $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], $body);
    }

    public function testValidStructuredAddress(): void
    {
        $client = new RecordingClient([self::json(self::VALID)]);

        $result = self::api($client)->address()->validate(Country::NO, new AddressQuery(
            addressType: AddressType::STREET,
            streetOrPlace: 'Kolåsveien',
            streetNumber: 9,
            postalCode: '1555',
            city: 'Son',
        ));

        self::assertSame(
            'https://api.bring.com/address/api/no/validation?street_or_place=Kol%C3%A5sveien&address_type=street&postal_code=1555&city=Son&street_number=9',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertTrue($result->valid);
        self::assertSame('1817301', $result->match?->addressId);
        self::assertSame([], $result->reasons);
        self::assertSame([], $result->suggestions);
    }

    public function testInvalidAddressHasReasonsAndSuggestions(): void
    {
        $client = new RecordingClient([self::json(self::INVALID_STREET)]);

        $result = self::api($client)->address()->validate(Country::NO, 'kolåsvegen 9, 1555 Son');

        self::assertSame(
            'https://api.bring.com/address/api/no/validation?address=kol%C3%A5svegen%209%2C%201555%20Son',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertFalse($result->valid);
        self::assertNull($result->match);
        self::assertSame(['STREET_NAME_DOES_NOT_EXIST'], $result->reasonCodes());
        self::assertSame('Requested street name not found', $result->reasons[0]->description);
        self::assertCount(1, $result->suggestions);
        self::assertSame('Kolåsveien', $result->suggestions[0]->streetName);
    }

    public function testAddressNotFound(): void
    {
        $client = new RecordingClient([self::json(self::NOT_FOUND)]);

        $result = self::api($client)->address()->validate(Country::NO, 'nowhere 1, 0000 X');

        self::assertFalse($result->valid);
        self::assertSame(['ADDRESS_NOT_FOUND'], $result->reasonCodes());
        self::assertSame([], $result->suggestions);
    }
}
