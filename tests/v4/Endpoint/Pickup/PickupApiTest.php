<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Pickup;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Pickup\PickupAddress;
use Bring\Api\Endpoint\Pickup\PickupApi;
use Bring\Api\Endpoint\Pickup\PickupDetails;
use Bring\Api\Endpoint\Pickup\PickupOptionsRequest;
use Bring\Api\Endpoint\Pickup\PickupOptionsType;
use Bring\Api\Endpoint\Pickup\PickupOrderRequest;
use Bring\Api\Endpoint\Pickup\PickupPackages;
use Bring\Api\Endpoint\Pickup\PickupService;
use Bring\Api\Endpoint\Pickup\PickupUnits;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PickupApi::class)]
#[CoversClass(PickupOrderRequest::class)]
final class PickupApiTest extends TestCase
{
    /** "Pickup Order Response" example of the Pickup API OpenAPI document. */
    private const CREATE_RESPONSE = <<<'JSON'
        {
          "pickupConfirmation": {
            "status": "OK",
            "earliestPickupDate": 1720159200000,
            "latestPickupDate": 1720188000000,
            "url": "https://www.mybring.com/order-pickup/receipt/xxxxxxxxx",
            "packageNumber": "123456789012345678",
            "isoFormattedEarliestPickupDateTime": "2024-05-27T08:00:00.000+00:00",
            "isoFormattedLatestPickupDateTime": "2024-05-27T16:00:00.000+00:00"
          },
          "errors": null
        }
        JSON;

    public function testCreatePostsTheParcelPickupNorwayExample(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::CREATE_RESPONSE)]);
        $pickup = self::api($client);

        $resp = $pickup->create(new PickupOrderRequest(
            service: PickupService::PARCEL,
            countryCode: Country::NO,
            customerNumber: '************',
            companyName: 'Norsk Bedrift AS',
            pickupAddress: new PickupAddress(
                street: 'Testsvingen 12',
                postalCode: '0263',
                city: 'OSLO',
                email: 'norsk.bedrift@example.com',
                phoneNumber: '+4712345678',
                message: 'Hentes på baksiden',
            ),
            pickupDate: new \DateTimeImmutable('2015-12-03'),
            pickupDetails: new PickupDetails(
                packages: new PickupPackages(count: 2, weightInGrams: 1000),
                pallets: new PickupUnits(count: 1, weightInGrams: 15000),
                postContainers: new PickupUnits(count: 0),
            ),
            testIndicator: true,
        ));

        $req = $client->lastRequest();
        self::assertSame('POST', $req->getMethod());
        self::assertSame('https://api.bring.com/pickup/api/create', (string) $req->getUri());
        self::assertSame('true', $req->getHeaderLine(HeaderNames::TEST_MODE));
        // The spec's "Parcel pickup Norway" example, minus its null-valued
        // pickupIsReadyAtTime ("currently not in use") and pickupTimeZone.
        self::assertEquals([
            'customerInformation' => ['customerNumber' => '************', 'companyName' => 'Norsk Bedrift AS'],
            'pickupAddress' => [
                'street' => 'Testsvingen 12',
                'postalCode' => '0263',
                'city' => 'OSLO',
                'email' => 'norsk.bedrift@example.com',
                'phoneNumber' => '+4712345678',
                'message' => 'Hentes på baksiden',
            ],
            'pickupDate' => '2015-12-03',
            'countryCode' => 'NO',
            'service' => 'PARCEL',
            'pickupDetails' => [
                'packages' => ['count' => 2, 'weightInGrams' => 1000],
                'pallets' => ['count' => 1, 'weightInGrams' => 15000],
                'postContainers' => ['count' => 0],
            ],
        ], json_decode((string) $req->getBody(), true));

        self::assertSame('OK', $resp->status);
        self::assertSame('123456789012345678', $resp->packageNumber);
        self::assertSame('https://www.mybring.com/order-pickup/receipt/xxxxxxxxx', $resp->url);
        self::assertSame('2024-05-27T08:00:00+00:00', $resp->earliestPickup?->format(\DATE_ATOM));
        self::assertSame('2024-05-27T16:00:00+00:00', $resp->latestPickup?->format(\DATE_ATOM));
    }

    public function testCreateSerialisesTheGroupageExample(): void
    {
        $request = new PickupOrderRequest(
            service: PickupService::CARGO,
            countryCode: Country::NO,
            customerNumber: '*******',
            companyName: 'Norsk Bedrift AS',
            pickupAddress: new PickupAddress('Testsvingen 12', '0263', 'OSLO', 'norsk.bedrift@example.com', '+4712345678', message: 'Hentes på baksiden'),
            pickupDate: new \DateTimeImmutable('2015-12-03'),
            pickupDetails: new PickupDetails(packages: new PickupPackages(count: 2, weightInGrams: 1000, volumeInDm3: 40)),
            pickupTimeZone: 'Europe/Oslo',
        );

        $body = $request->toArray();
        self::assertSame('CARGO', $body['service']);
        self::assertSame('Europe/Oslo', $body['pickupTimeZone']);
        self::assertSame(['packages' => ['count' => 2, 'weightInGrams' => 1000, 'volumeInDm3' => 40]], $body['pickupDetails']);
        self::assertArrayNotHasKey('testIndicatorForTesting', $body);
    }

    public function testEpochMillisAreUsedWhenIsoFieldsAreMissing(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupConfirmation":{"status":"OK","earliestPickupDate":1720159200000,"latestPickupDate":1720188000000,"packageNumber":"1"},"errors":null}')]);

        $resp = self::api($client)->create(self::minimalOrder());

        self::assertSame('2024-07-05T06:00:00+00:00', $resp->earliestPickup?->format(\DATE_ATOM));
        self::assertSame('2024-07-05T14:00:00+00:00', $resp->latestPickup?->format(\DATE_ATOM));
    }

    public function testModifyPutsTheNewDate(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"status":"ACCEPTED"}')]);

        $resp = self::api($client)->modify('70438101263797410', new \DateTimeImmutable('2026-05-06'));

        $req = $client->lastRequest();
        self::assertSame('PUT', $req->getMethod());
        self::assertSame('https://api.bring.com/pickup/api/modify/70438101263797410', (string) $req->getUri());
        self::assertSame(['date' => '2026-05-06'], json_decode((string) $req->getBody(), true));
        self::assertTrue($resp->isAccepted());
    }

    public function testModifyAndCancelNeverCarryTheTestHeader(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"status":"ACCEPTED"}'), new Response(200, [], '{"status":"ACCEPTED"}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client, retry: false)
            ->withTestMode();
        $pickup = new PickupApi($api->transport());

        $pickup->modify('1', new \DateTimeImmutable('2026-05-06'));
        self::assertSame('', $client->lastRequest()->getHeaderLine(HeaderNames::TEST_MODE));
        $pickup->cancel('1');
        self::assertSame('', $client->lastRequest()->getHeaderLine(HeaderNames::TEST_MODE));
    }

    public function testCancelDeletesTheShipment(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"status":"ACCEPTED"}')]);

        $resp = self::api($client)->cancel('70438101263797410');

        $req = $client->lastRequest();
        self::assertSame('DELETE', $req->getMethod());
        self::assertSame('https://api.bring.com/pickup/api/cancel/70438101263797410', (string) $req->getUri());
        self::assertSame('ACCEPTED', $resp->status);
    }

    public function testCancelFailureSurfacesBringMessage(): void
    {
        $client = new RecordingClient([new Response(404, [], '{"status":"FAILED","error":{"message":"Could not find existing pickup order"}}')]);

        try {
            self::api($client)->cancel('1');
            self::fail('Expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertStringContainsString('Could not find existing pickup order', $e->getMessage());
        }
    }

    public function testOptionsSendsQueryAndParsesTheSpecExample(): void
    {
        $client = new RecordingClient([new Response(200, [], <<<'JSON'
            {"price":{"amountWithVAT":535.0,"amountWithoutVAT":428.0,"vat":107.0},
             "pickupOptions":[{"date":"2026-05-15","from":"08:00:00","to":"16:00:00"},{"date":"2026-05-18","from":"08:00:00","to":"16:00:00"}]}
            JSON)]);

        $resp = self::api($client)->options(new PickupOptionsRequest(
            type: PickupOptionsType::PARCEL,
            countryCode: Country::NO,
            shippingDate: new \DateTimeImmutable('2026-05-15'),
            postalCode: '0150',
            numberOfAlternativePickupDates: 3,
            customerNumber: '123456789',
        ));

        $req = $client->lastRequest();
        self::assertSame('GET', $req->getMethod());
        self::assertSame(
            'https://api.bring.com/pickup/api/pickup-options?type=PARCEL&countryCode=NO&shippingDate=2026-05-15&postalCode=0150&numberOfAlternativePickupDates=3&customerNumber=123456789',
            (string) $req->getUri(),
        );
        self::assertSame(['amountWithVAT' => 535.0, 'amountWithoutVAT' => 428.0, 'vat' => 107.0], $resp->price);
        self::assertCount(2, $resp->pickupOptions);
        self::assertSame('2026-05-18', $resp->pickupOptions[1]['date']->format('Y-m-d'));
        self::assertSame('08:00:00', $resp->pickupOptions[1]['from']);
        self::assertSame('16:00:00', $resp->pickupOptions[1]['to']);
    }

    public function testOptionsWithoutPrice(): void
    {
        $client = new RecordingClient([new Response(200, [], '{"pickupOptions":[]}')]);

        $resp = self::api($client)->options(new PickupOptionsRequest(PickupOptionsType::MAILBOX, Country::NO, new \DateTimeImmutable('2026-05-15'), '0150'));

        self::assertNull($resp->price);
        self::assertSame([], $resp->pickupOptions);
        self::assertSame('https://api.bring.com/pickup/api/pickup-options?type=MAILBOX&countryCode=NO&shippingDate=2026-05-15&postalCode=0150', (string) $client->lastRequest()->getUri());
    }

    public function testWeightOnBothLevelsIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PickupDetails(packages: new PickupPackages(1, weightInGrams: 100), weightInGrams: 100);
    }

    public function testEmailLongerThanSpecMaximumIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PickupAddress('Street 1', '0150', 'Oslo', str_repeat('a', 50) . '@example.com', '+4712345678');
    }

    private static function api(RecordingClient $client): PickupApi
    {
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client, retry: false);

        return new PickupApi($api->transport());
    }

    private static function minimalOrder(): PickupOrderRequest
    {
        return new PickupOrderRequest(
            PickupService::PARCEL,
            Country::NO,
            '5',
            'Acme AS',
            new PickupAddress('Street 1', '0150', 'Oslo', 'a@example.com', '+4712345678'),
            new \DateTimeImmutable('2030-01-02'),
        );
    }
}
