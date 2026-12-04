<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Shipping;

use Bring\Api\Endpoint\Shipping\PriceRequest;
use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PriceRequest::class)]
final class PriceRequestTest extends TestCase
{
    private function request(Product ...$products): PriceRequest
    {
        return new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1712',
            toCountry: Country::NO,
            toPostalCode: '0150',
            packages: [['weightInGrams' => 1000]],
            products: array_values($products),
        );
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private static function consignment(array $body): array
    {
        self::assertIsArray($body['consignments']);
        self::assertCount(1, $body['consignments']);
        $consignment = $body['consignments'][0];
        self::assertIsArray($consignment);

        /** @var array<string, mixed> $consignment */
        return $consignment;
    }

    public function testProductsSerialiseToBringNumericServiceCodes(): void
    {
        $c = self::consignment($this->request(Product::BUSINESS_PARCEL, Product::PICKUP_PARCEL)->toJsonBody());

        // Shipping Guide v2 prices by numeric code, not the v2 string name.
        self::assertSame([['id' => '5000'], ['id' => '5800']], $c['products']);
    }

    public function testCrossBorderProductsUseTheirCrossBorderCodes(): void
    {
        $c = self::consignment((new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1640',
            toCountry: Country::SE,
            toPostalCode: '65631',
            packages: [['weightInGrams' => 1000]],
            products: [Product::PICKUP_PARCEL, Product::BUSINESS_PARCEL, Product::HOME_DELIVERY_PARCEL],
        ))->toJsonBody());

        // 5800/5000/5600 are Parcel Norway domestic; Norway to Sweden is 0340/0330/0349.
        self::assertSame([['id' => '0340'], ['id' => '0330'], ['id' => '0349']], $c['products']);
    }

    public function testAtLeastOneProductIsRequired(): void
    {
        // Bring: "Product id is mandatory on each consignment." There is no
        // "all available products" request.
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one product');

        $this->request();
    }

    public function testEveryPackageIsItsOwnEntry(): void
    {
        // The GET form priced 1, 2 and 20 packages alike; the POST body lists
        // each package, which is what makes Bring price all of them.
        $c = self::consignment((new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1712',
            toCountry: Country::NO,
            toPostalCode: '0150',
            packages: [
                ['weightInGrams' => 1000, 'length' => 30, 'width' => 20, 'height' => 15],
                ['weightInGrams' => 2500],
                ['weightInGrams' => 400],
            ],
            products: [Product::PICKUP_PARCEL],
        ))->toJsonBody());

        self::assertSame([
            ['id' => '1', 'grossWeight' => 1000, 'length' => 30, 'width' => 20, 'height' => 15],
            ['id' => '2', 'grossWeight' => 2500],
            ['id' => '3', 'grossWeight' => 400],
        ], $c['packages']);
    }

    public function testRouteAndOptionsGoWhereTheSchemaPutsThem(): void
    {
        $body = (new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1640',
            toCountry: Country::SE,
            toPostalCode: '65631',
            packages: [['weightInGrams' => 1000]],
            products: [Product::BUSINESS_PARCEL],
            additional: [AdditionalService::EVARSLING, AdditionalService::SWAP],
            language: Language::NORWEGIAN_BOKMAL,
            shippingDate: new \DateTimeImmutable('2026-11-09 07:05'),
            edi: true,
        ))->toJsonBody();
        $c = self::consignment($body);

        self::assertSame('NO', $c['fromCountryCode']);
        self::assertSame('1640', $c['fromPostalCode']);
        self::assertSame('SE', $c['toCountryCode']);
        self::assertSame('65631', $c['toPostalCode']);
        // eVarsling is 2084 for both APIs; Swap is 1122 in Booking but SWAP here.
        self::assertSame([['id' => '2084'], ['id' => 'SWAP']], $c['additionalServices']);
        self::assertSame(['year' => '2026', 'month' => '11', 'day' => '9', 'hour' => '7', 'minute' => '05'], $c['shippingDate']);
        self::assertSame('NO', $body['language']);
        self::assertTrue($body['withPrice']);
        self::assertFalse($body['withExpectedDelivery']);
        self::assertTrue($body['edi']);
        self::assertFalse($body['postingAtPostoffice']);
    }

    public function testALanguageTheBodyCannotCarryIsLeftOut(): void
    {
        $body = (new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1712',
            toCountry: Country::NO,
            toPostalCode: '0150',
            packages: [['weightInGrams' => 1000]],
            products: [Product::PICKUP_PARCEL],
            language: Language::FINNISH,
        ))->toJsonBody();

        self::assertArrayNotHasKey('language', $body);
    }

    public function testEndpointsCanForceTheirFlagOn(): void
    {
        $request = new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1712',
            toCountry: Country::NO,
            toPostalCode: '0150',
            packages: [['weightInGrams' => 1000]],
            products: [Product::PICKUP_PARCEL],
            withPrice: false,
        );

        self::assertFalse($request->toJsonBody()['withPrice']);
        self::assertTrue($request->toJsonBody(withPrice: true)['withPrice']);
        self::assertTrue($request->toJsonBody(withExpectedDelivery: true)['withExpectedDelivery']);
    }
}
