<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Enum;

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
}
