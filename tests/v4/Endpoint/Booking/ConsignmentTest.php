<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookingProduct;
use Bring\Api\Endpoint\Booking\Consignment;
use Bring\Api\Endpoint\Booking\CustomsDeclaration;
use Bring\Api\Endpoint\Booking\CustomsInformation;
use Bring\Api\Endpoint\Booking\NatureOfCargo;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Consignment::class)]
#[CoversClass(CustomsInformation::class)]
#[CoversClass(CustomsDeclaration::class)]
final class ConsignmentTest extends TestCase
{
    public function testSerialisesTheIossCustomsExample(): void
    {
        // Spec example "Brevpakke Utland IOSS example".
        $consignment = new Consignment(
            product: new BookingProduct(Product::BUSINESS_PARCEL),
            sender: self::address('Demo Sender', Country::NO),
            recipient: self::address('Demo Recipient', Country::NL),
            packages: [new Package(weightInKg: 1)],
            shippingDateTime: new \DateTimeImmutable('2024-11-26T10:21:32Z'),
            customsInformation: new CustomsInformation(
                customsDeclarations: [
                    new CustomsDeclaration(
                        goodsDescription: 'shampoo',
                        amount: 100,
                        currency: 'NOK',
                        customsArticleNumber: '123456',
                        countryCodeOrigin: 'NO',
                        grossWeight: 1,
                        netWeight: 1,
                        numberOfPieces: 4,
                        productIdentifiers: ['merchant' => 'SHOP-100234', 'nonStandard' => 'SHAMPOO-250ML', 'standard' => '7038010009457'],
                    ),
                ],
                natureOfCargo: NatureOfCargo::SALE_OF_GOODS,
                consent: true,
                ioss: 'IM0123456789',
            ),
            importer: new Address(
                'Demo Importer',
                'Demo importer address line 1',
                'Demo importer address line 2',
                '1011',
                'Amsterdam',
                Country::NL,
                vatNumber: '12345678',
            ),
            exporter: new Address('Demo Exporter', 'Demo exporter address line 1', 'Demo exporter address line 2', '0259', 'OSLO', Country::NO),
        );

        $a = $consignment->toArray();

        self::assertSame('2024-11-26T10:21:32+00:00', $a['shippingDateTime']);
        self::assertEquals([
            'ioss' => 'IM0123456789',
            'natureOfCargo' => ['type' => 'SALE_OF_GOODS'],
            'consent' => true,
            'customsDeclarations' => [[
                'goodsDescription' => 'shampoo',
                'customsArticleNumber' => '123456',
                'grossWeight' => 1,
                'netWeight' => 1,
                'amount' => 100,
                'currency' => 'NOK',
                'countryCodeOrigin' => 'NO',
                'numberOfPieces' => 4,
                'productIdentifiers' => ['merchant' => 'SHOP-100234', 'nonStandard' => 'SHAMPOO-250ML', 'standard' => '7038010009457'],
            ]],
        ], $a['customsInformation']);
        self::assertEquals([
            'name' => 'Demo Importer',
            'addressLine' => 'Demo importer address line 1',
            'addressLine2' => 'Demo importer address line 2',
            'postalCode' => '1011',
            'city' => 'Amsterdam',
            'countryCode' => 'NL',
            'vatNumber' => '12345678',
        ], $a['parties']['importer']);
        self::assertSame('Demo Exporter', $a['parties']['exporter']['name']);
        self::assertArrayNotHasKey('customsDeclaration', $a['product']);
    }

    public function testNvitCustomsInformationWithoutConsentOrNatureOfCargo(): void
    {
        // Spec example "Norwegian Parcels with NVIT information".
        $info = new CustomsInformation(
            customsDeclarations: [
                new CustomsDeclaration('Shampoo', 200, 'NOK', '330510', 'CH', 3.2, 3, 2),
                new CustomsDeclaration('Cotton t-shirts', 1000, 'NOK', '610910', 'PL', 2.9, 2.5, 5),
            ],
            type: 'NVIT',
        );

        self::assertEquals([
            'customsDeclarations' => [
                ['amount' => 200, 'currency' => 'NOK', 'goodsDescription' => 'Shampoo', 'numberOfPieces' => 2, 'countryCodeOrigin' => 'CH', 'customsArticleNumber' => '330510', 'netWeight' => 3, 'grossWeight' => 3.2],
                ['amount' => 1000, 'currency' => 'NOK', 'goodsDescription' => 'Cotton t-shirts', 'numberOfPieces' => 5, 'countryCodeOrigin' => 'PL', 'customsArticleNumber' => '610910', 'netWeight' => 2.5, 'grossWeight' => 2.9],
            ],
            'type' => 'NVIT',
        ], $info->toArray());
    }

    public function testNatureOfCargoOtherNeedsDetail(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomsInformation([new CustomsDeclaration('Books', 10, 'NOK')], NatureOfCargo::OTHER);
    }

    public function testNatureOfCargoOtherWithDetail(): void
    {
        $info = new CustomsInformation([new CustomsDeclaration('Books', 10, 'NOK')], NatureOfCargo::OTHER, natureOfCargoDetail: 'Repair');

        self::assertSame(['type' => 'OTHER', 'detail' => 'Repair'], $info->toArray()['natureOfCargo']);
    }

    private static function address(string $name, Country $country): Address
    {
        return new Address($name, 'Line 1', null, '0259', 'OSLO', $country);
    }
}
