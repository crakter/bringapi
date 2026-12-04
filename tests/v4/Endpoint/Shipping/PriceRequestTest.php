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

    public function testOptionalOutputFlagsAreSentAsTheSchemaNamesThem(): void
    {
        // As in the "Alternative home delivery dates" request example.
        $body = (new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1555',
            toCountry: Country::NO,
            toPostalCode: '0173',
            packages: [['weightInGrams' => 250]],
            products: [Product::HOME_DELIVERY_PARCEL],
            withExpectedDelivery: true,
            numberOfAlternativeDeliveryDates: 3,
            withEstimatedDeliveryTime: true,
            withEnvironmentalData: true,
            withRewards: true,
        ))->toJsonBody();

        self::assertSame(3, $body['numberOfAlternativeDeliveryDates']);
        self::assertTrue($body['withEstimatedDeliveryTime']);
        self::assertTrue($body['withEnvironmentalData']);
        self::assertTrue($body['withRewards']);
    }

    public function testOptionalOutputFlagsDefaultToOff(): void
    {
        $body = $this->request(Product::PICKUP_PARCEL)->toJsonBody();

        self::assertArrayNotHasKey('numberOfAlternativeDeliveryDates', $body);
        self::assertFalse($body['withEstimatedDeliveryTime']);
        self::assertFalse($body['withEnvironmentalData']);
        self::assertFalse($body['withRewards']);
    }

    public function testBringAcceptsAtMostNineAlternativeDeliveryDates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1555',
            toCountry: Country::NO,
            toPostalCode: '0173',
            packages: [['weightInGrams' => 250]],
            products: [Product::HOME_DELIVERY_PARCEL],
            numberOfAlternativeDeliveryDates: 10,
        );
    }

    public function testConsignmentDetailsGoWhereTheSchemaPutsThem(): void
    {
        $c = self::consignment((new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1555',
            toCountry: Country::NO,
            toPostalCode: '0681',
            packages: [['weightInGrams' => 250]],
            products: [Product::PICKUP_PARCEL, Product::HOME_DELIVERY_PARCEL],
            customerNumber: '123456789',
            addressLine: 'Testsvingen 12',
            toCity: 'OSLO',
            pickupPointId: '121305',
            pickupPoints: ['10878', '112951'],
            dangerousGoods: ['1263'],
        ))->toJsonBody());

        // The customer number is per product; with it Bring adds the net price.
        self::assertSame([
            ['id' => '5800', 'customerNumber' => '123456789'],
            ['id' => '5600', 'customerNumber' => '123456789'],
        ], $c['products']);
        self::assertSame('Testsvingen 12', $c['addressLine']);
        self::assertSame('OSLO', $c['toCity']);
        self::assertSame('121305', $c['pickupPointId']);
        self::assertSame([['id' => '10878'], ['id' => '112951']], $c['pickupPoints']);
        self::assertSame(['unNumbers' => ['1263']], $c['dangerousGoods']);
    }

    public function testUnsetConsignmentDetailsAreLeftOut(): void
    {
        $c = self::consignment($this->request(Product::PICKUP_PARCEL)->toJsonBody());

        self::assertSame([['id' => '5800']], $c['products']);
        foreach (['addressLine', 'toCity', 'pickupPointId', 'pickupPoints', 'dangerousGoods', 'additionalServices'] as $field) {
            self::assertArrayNotHasKey($field, $c);
        }
    }

    public function testPackagesCarryDecimalsAndCargoMeasurements(): void
    {
        // As in the "Multiple packages, mixed measurements" request example,
        // plus the cargo-only fields of the Package schema.
        $c = self::consignment((new PriceRequest(
            fromCountry: Country::NO,
            fromPostalCode: '1555',
            toCountry: Country::NO,
            toPostalCode: '0173',
            packages: [
                ['weightInGrams' => 250, 'length' => 25, 'width' => 20.5, 'height' => 10.5],
                ['weightInGrams' => 442, 'volume' => 34.5],
                ['weightInGrams' => 120000.5, 'numberOfPallets' => 2, 'loadMeter' => 0.8, 'nonStackable' => true, 'volumeSpecial' => false],
            ],
            products: [Product::CARGO_GROUPAGE],
        ))->toJsonBody());

        self::assertSame([
            ['id' => '1', 'grossWeight' => 250, 'length' => 25, 'width' => 20.5, 'height' => 10.5],
            ['id' => '2', 'grossWeight' => 442, 'volume' => 34.5],
            ['id' => '3', 'grossWeight' => 120000.5, 'volumeSpecial' => false, 'nonStackable' => true, 'numberOfPallets' => 2, 'loadMeter' => 0.8],
        ], $c['packages']);
    }
}
