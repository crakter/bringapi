<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\PostalCode;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\PostalCode\PostalCodeApi;
use Bring\Api\Endpoint\PostalCode\PostalCodeResponse;
use Bring\Api\Enum\Country;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** Fixtures are the answers api.bring.com gives for 0150 and 9999 in Norway. */
#[CoversClass(PostalCodeApi::class)]
#[CoversClass(PostalCodeResponse::class)]
final class PostalCodeApiTest extends TestCase
{
    public function testValidPostalCode(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"postalCodeType":"NORMAL","result":"OSLO","valid":true}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->postalCode()->lookup('0150', Country::NO);

        self::assertSame(
            'https://api.bring.com/shippingguide/api/postalCode.json?pnr=0150&country=NO',
            (string) $client->lastRequest()->getUri(),
        );
        self::assertTrue($resp->valid);
        self::assertSame('OSLO', $resp->city);
        self::assertSame('0150', $resp->postalCode);
        self::assertSame('NORMAL', $resp->postalCodeType);
    }

    public function testInvalidPostalCodeHasNoCity(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"postalCodeType":"UNKNOWN","result":"Ugyldig postnummer","valid":false}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $resp = $api->postalCode()->lookup('9999', Country::NO);

        self::assertFalse($resp->valid);
        self::assertNull($resp->city, 'the error text must not be reported as a city');
        self::assertSame('9999', $resp->postalCode);
        self::assertSame('UNKNOWN', $resp->postalCodeType);
        self::assertSame('Ugyldig postnummer', $resp->raw['result']);
    }
}
