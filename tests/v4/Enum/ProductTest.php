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
}
