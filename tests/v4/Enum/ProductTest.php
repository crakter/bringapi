<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Enum;

use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Product::class)]
final class ProductTest extends TestCase
{
    /**
     * The "API Request" codes of https://developer.bring.com/api/services/.
     *
     * @return iterable<string, array{Product, string}>
     */
    public static function bookingCodes(): iterable
    {
        yield 'Business Parcel Bulk is 0332, not groupage' => [Product::BUSINESS_PARCEL_BULK, '0332'];
        yield 'PickUp Parcel Bulk is 0342' => [Product::PICKUP_PARCEL_BULK, '0342'];
        yield 'groupage is 5100, not partload' => [Product::CARGO_GROUPAGE, '5100'];
        yield 'Pickup parcel' => [Product::PICKUP_PARCEL, '5800'];
        yield 'Business parcel' => [Product::BUSINESS_PARCEL, '5000'];
        yield 'Return from pick-up point' => [Product::RETURN_PICKUP_PARCEL, '9300'];
        yield 'Return business parcel' => [Product::RETURN_BUSINESS_PARCEL, '9000'];
    }

    #[DataProvider('bookingCodes')]
    public function testBookingProductIdIsTheDocumentedCode(Product $product, string $code): void
    {
        self::assertSame($code, $product->bookingProductId());
    }

    /** @return iterable<string, array{Product, string, string}> */
    public static function routeCodes(): iterable
    {
        yield 'Pickup parcel' => [Product::PICKUP_PARCEL, '5800', '0340'];
        yield 'Business parcel' => [Product::BUSINESS_PARCEL, '5000', '0330'];
        yield 'Home delivery parcel' => [Product::HOME_DELIVERY_PARCEL, '5600', '0349'];
        yield 'Business pallet' => [Product::BUSINESS_PALLET, '5400', '0336'];
        yield 'Pickup parcel return' => [Product::RETURN_PICKUP_PARCEL, '9300', '0341'];
        yield 'Business parcel return' => [Product::RETURN_BUSINESS_PARCEL, '9000', '0331'];
    }

    #[DataProvider('routeCodes')]
    public function testCodeForPicksTheDomesticNorwayOrTheNordicCode(Product $product, string $domestic, string $other): void
    {
        self::assertSame($domestic, $product->codeFor(Country::NO, Country::NO));
        self::assertSame($other, $product->codeFor(Country::NO, Country::SE));
        self::assertSame($other, $product->codeFor(Country::SE, Country::NO));
        self::assertSame($other, $product->codeFor(Country::SE, Country::SE));
        self::assertSame($other, $product->codeFor(Country::DK, Country::DK));
    }

    public function testCodeForIgnoresTheRouteOfASingleCodeService(): void
    {
        self::assertSame('0342', Product::PICKUP_PARCEL_BULK->codeFor(Country::SE, Country::NO));
        self::assertSame('3584', Product::MAILBOX_PARCEL->codeFor(Country::NO, Country::NO));
    }

    /** @return list<Product> */
    private static function currentProducts(): array
    {
        return array_values(array_filter(
            Product::cases(),
            static fn (Product $p): bool => !str_contains((string) (new \ReflectionEnumBackedCase(Product::class, $p->name))->getDocComment(), '@deprecated'),
        ));
    }

    public function testEveryCurrentServiceHasADocumentedCode(): void
    {
        $codes = [];
        foreach (self::currentProducts() as $product) {
            $code = $product->codeFor(Country::NO, Country::NO);
            self::assertMatchesRegularExpression('/^(\d{4}|OIL_EXPRESS|PROJECT_LOGISTICS)$/', $code, $product->name);
            $codes[] = $code;
        }

        self::assertSame($codes, array_values(array_unique($codes)), 'two current cases name the same service');
    }

    public function testNewlyListedServices(): void
    {
        self::assertSame('5100', Product::BUSINESS_GROUPAGE->codeFor(Country::NO, Country::NO));
        self::assertSame('5300', Product::BUSINESS_PARTLOAD->codeFor(Country::NO, Country::NO));
        self::assertSame('4850', Product::BUSINESS_PARCEL_EXPRESS->codeFor(Country::NO, Country::NO));
        self::assertSame('0344', Product::PARCEL_LOCKER->codeFor(Country::NO, Country::SE));
        self::assertSame('2778', Product::HOME_DELIVERY_RETURN->codeFor(Country::SE, Country::SE));
        self::assertSame('3620', Product::SAME_DAY_DISTRIBUTION_PARCEL->codeFor(Country::NO, Country::NO));
        self::assertSame('OIL_EXPRESS', Product::SUPPLY_BASE_LOGISTICS->codeFor(Country::NO, Country::NO));
    }

    public function testRetiredServicesKeepWhatTheyWereSentAs(): void
    {
        self::assertSame('4850', Product::EXPRESS_NORDIC_0900->codeFor(Country::NO, Country::NO));
        self::assertSame('EXPRESS_INTERNATIONAL', Product::EXPRESS_INTERNATIONAL->codeFor(Country::NO, Country::SE));
        self::assertSame('9100', Product::RETURN_BUSINESS_PALLET->bookingProductId());
        self::assertSame('HOME_DELIVERY_PARCEL', Product::HOME_DELIVERY_PARCEL->bookingProductId());
        self::assertSame('BUSINESS_PALLET', Product::BUSINESS_PALLET->bookingProductId());
        self::assertSame('5100', Product::BUSINESS_GROUPAGE->bookingProductId());
    }
}
