<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\Endpoint\Booking\BookingAdditionalService;
use Bring\Api\Endpoint\Booking\BookingProduct;
use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BookingProduct::class)]
#[CoversClass(BookingAdditionalService::class)]
final class BookingProductTest extends TestCase
{
    public function testMixesEnumRawCodeAndDetailedServices(): void
    {
        $product = new BookingProduct(Product::BUSINESS_PARCEL, [
            AdditionalService::EVARSLING,
            '1081',
            // Dangerous goods example from Bring's service portfolio.
            new BookingAdditionalService('1245', [
                'unNumber' => '3295',
                'containerId' => '1236',
                'weightInGrams' => '500000',
                'commodity' => 'HYDROKARBONER, FLYTENDE, N.O.S.',
                'packingGroup' => 'III',
                'dangerClass' => '',
                'safetyMarkCode' => '3',
                'tunnelRestrictionCode' => '(D/E)',
                'nosDescription' => 'Test nos description',
            ]),
        ]);

        $services = $product->toArray()['additionalServices'];

        self::assertSame(['id' => AdditionalService::EVARSLING->value], $services[0]);
        self::assertSame(['id' => '1081'], $services[1]);
        self::assertSame([
            'id' => '1245',
            'unNumber' => '3295',
            'containerId' => '1236',
            'weightInGrams' => '500000',
            'commodity' => 'HYDROKARBONER, FLYTENDE, N.O.S.',
            'packingGroup' => 'III',
            'dangerClass' => '',
            'safetyMarkCode' => '3',
            'tunnelRestrictionCode' => '(D/E)',
            'nosDescription' => 'Test nos description',
        ], $services[2]);
    }

    public function testCashOnDeliveryMatchesTheServicePortfolioExample(): void
    {
        $cod = BookingAdditionalService::cashOnDelivery(
            '1000',
            accountNumber: '12345678903',
            amount: 1000,
            currencyCode: 'NOK',
            codMessage: 'A valid customer identification number',
            codMessageType: 'kid',
        );

        self::assertSame([
            'id' => '1000',
            'accountNumber' => '12345678903',
            'accountType' => null,
            'amount' => 1000,
            'currencyCode' => 'NOK',
            'codMessage' => ['value' => 'A valid customer identification number', 'type' => 'kid'],
        ], $cod->toArray());
    }

    public function testEnumCaseAsDetailedServiceId(): void
    {
        $s = new BookingAdditionalService(AdditionalService::POSTOPPKRAV, ['amount' => 10]);

        self::assertSame(AdditionalService::POSTOPPKRAV->value, $s->code());
        self::assertSame(['id' => AdditionalService::POSTOPPKRAV->value, 'amount' => 10], $s->toArray());
    }

    public function testIdInsideFieldsIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new BookingAdditionalService('1000', ['id' => '0051']);
    }
}
