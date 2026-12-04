<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Dto\Contact;
use Bring\Api\Dto\Package;
use Bring\Api\Endpoint\Booking\BookingPickupPoint;
use Bring\Api\Endpoint\Booking\BookingProduct;
use Bring\Api\Endpoint\Booking\Consignment;
use Bring\Api\Endpoint\Booking\CustomsDeclaration;
use Bring\Api\Endpoint\Booking\CustomsInformation;
use Bring\Api\Endpoint\Booking\NatureOfCargo;
use Bring\Api\Endpoint\Booking\TimeWindow;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function testNordicParcelsPickupPoint(): void
    {
        // Spec example "Nordic Parcels": "pickupPoint": {"id": "599435", "countryCode": "DK"}
        $a = self::consignment(pickupPoint: new BookingPickupPoint('599435', Country::DK))->toArray();

        self::assertSame(['id' => '599435', 'countryCode' => 'DK'], $a['parties']['pickupPoint']);
    }

    public function testHomeMailboxParcelReturnToAndReferences(): void
    {
        // Spec example "Pakke hjem i postkassen (Home mailbox Parcel) VOEC example".
        $a = self::consignment(
            returnTo: new Address('Return To Sender Name', 'Demo Return To Address 15', '', '0150', 'Oslo', Country::NO),
            consolidatedShipmentId: 'REF-123456789',
        )->toArray();

        self::assertEquals(
            ['name' => 'Return To Sender Name', 'addressLine' => 'Demo Return To Address 15', 'addressLine2' => '', 'postalCode' => '0150', 'city' => 'Oslo', 'countryCode' => 'NO'],
            $a['parties']['returnTo'],
        );
        self::assertSame(['consolidatedShipmentId' => 'REF-123456789'], $a['references']);
    }

    public function testCargoInternationalConsignorAndConsignee(): void
    {
        $a = self::consignment(
            consignor: new Address('Swedish Consignor', 'Testveien 123', null, '12000', 'STOCKHOLM', Country::SE),
            consignee: new Address('Norwegian Consignee', 'Testveien 1', null, '0150', 'Oslo', Country::NO),
        )->toArray();

        self::assertSame('Swedish Consignor', $a['parties']['consignor']['name']);
        self::assertSame('Norwegian Consignee', $a['parties']['consignee']['name']);
    }

    public function testReturnProductQrCodesAndCustomerSpecifiedTimes(): void
    {
        $start = new \DateTimeImmutable('2026-12-08T08:00:00+01:00');
        $end = new \DateTimeImmutable('2026-12-08T16:00:00+01:00');

        $a = self::consignment(
            returnProduct: '9300',
            generateQrCodes: true,
            customerSpecifiedDeliveryDateTime: $start,
            customerSpecifiedDelivery: new TimeWindow($start, $end),
            customerSpecifiedDispatch: new TimeWindow($start, $end),
            customerSpecifiedDispatchDateTime: $end,
        )->toArray();

        self::assertSame(['id' => '9300'], $a['returnProduct']);
        self::assertTrue($a['generateQrCodes']);
        self::assertSame('2026-12-08T08:00:00+01:00', $a['customerSpecifiedDeliveryDateTime']);
        self::assertSame(['startDateTime' => '2026-12-08T08:00:00+01:00', 'endDateTime' => '2026-12-08T16:00:00+01:00'], $a['customerSpecifiedDelivery']);
        self::assertSame(['startDateTime' => '2026-12-08T08:00:00+01:00', 'endDateTime' => '2026-12-08T16:00:00+01:00'], $a['customerSpecifiedDispatch']);
        self::assertSame('2026-12-08T16:00:00+01:00', $a['customerSpecifiedDispatchDateTime']);
    }

    public function testOptionalFieldsAreOmittedByDefault(): void
    {
        $a = self::consignment()->toArray();

        self::assertSame(['shippingDateTime', 'product', 'parties', 'packages'], array_keys($a));
        self::assertSame(['sender', 'recipient'], array_keys($a['parties']));
    }

    public function testReturnProductEnumUsesTheBookingCode(): void
    {
        $a = self::consignment(returnProduct: Product::RETURN_PICKUP_PARCEL)->toArray();

        self::assertSame(['id' => '9300'], $a['returnProduct']);
    }

    public function testCrossBorderProductsGetTheirCrossBorderCode(): void
    {
        // BUSINESS_PARCEL is 5000 inside Norway but 0330 from Norway to
        // Sweden; its return counterpart likewise 9000 / 0331.
        $a = (new Consignment(
            product: new BookingProduct(Product::BUSINESS_PARCEL),
            sender: self::address('Demo Sender', Country::NO),
            recipient: self::address('Demo Recipient', Country::SE),
            packages: [new Package(weightInKg: 1)],
            returnProduct: Product::RETURN_BUSINESS_PARCEL,
        ))->toArray();

        self::assertSame('0330', $a['product']['id']);
        self::assertSame(['id' => '0331'], $a['returnProduct']);
    }

    public function testDomesticNorwayProductsGetTheirDomesticCode(): void
    {
        $a = (new Consignment(
            product: new BookingProduct(Product::HOME_DELIVERY_PARCEL),
            sender: self::address('Demo Sender', Country::NO),
            recipient: self::address('Demo Recipient', Country::NO),
            packages: [new Package(weightInKg: 1)],
        ))->toArray();

        self::assertSame('5600', $a['product']['id']);
    }

    public function testConsolidatedShipmentIdLongerThan35IsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        self::consignment(consolidatedShipmentId: str_repeat('x', 36));
    }

    private static function consignment(
        ?BookingPickupPoint $pickupPoint = null,
        ?Address $returnTo = null,
        ?Address $consignor = null,
        ?Address $consignee = null,
        Product|string|null $returnProduct = null,
        ?bool $generateQrCodes = null,
        ?string $consolidatedShipmentId = null,
        ?\DateTimeInterface $customerSpecifiedDeliveryDateTime = null,
        ?TimeWindow $customerSpecifiedDelivery = null,
        ?TimeWindow $customerSpecifiedDispatch = null,
        ?\DateTimeInterface $customerSpecifiedDispatchDateTime = null,
    ): Consignment {
        return new Consignment(
            product: new BookingProduct('5800'),
            sender: self::address('Demo Sender', Country::NO),
            recipient: self::address('Demo Recipient', Country::NO),
            packages: [new Package(weightInKg: 1)],
            shippingDateTime: new \DateTimeImmutable('2026-12-07T10:00:00+01:00'),
            pickupPoint: $pickupPoint,
            returnTo: $returnTo,
            consignor: $consignor,
            consignee: $consignee,
            returnProduct: $returnProduct,
            generateQrCodes: $generateQrCodes,
            consolidatedShipmentId: $consolidatedShipmentId,
            customerSpecifiedDeliveryDateTime: $customerSpecifiedDeliveryDateTime,
            customerSpecifiedDelivery: $customerSpecifiedDelivery,
            customerSpecifiedDispatch: $customerSpecifiedDispatch,
            customerSpecifiedDispatchDateTime: $customerSpecifiedDispatchDateTime,
        );
    }

    /** @return iterable<string, array{Address, string}> */
    public static function tooLongParties(): iterable
    {
        $long = static fn (int $n): string => str_repeat('x', $n);
        yield 'addressLine' => [new Address('A', $long(36), null, '0150', 'Oslo', Country::NO), 'recipient.addressLine'];
        yield 'addressLine2' => [new Address('A', 'Street 1', $long(36), '0150', 'Oslo', Country::NO), 'recipient.addressLine2'];
        yield 'city' => [new Address('A', 'Street 1', null, '0150', $long(36), Country::NO), 'recipient.city'];
        yield 'reference' => [new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO, reference: $long(36)), 'recipient.reference'];
        yield 'additionalAddressInfo' => [new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO, additionalAddressInfo: $long(71)), 'recipient.additionalAddressInfo'];
        yield 'vatNumber' => [new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO, vatNumber: $long(31)), 'recipient.vatNumber'];
        yield 'email' => [new Address('A', 'Street 1', null, '0150', 'Oslo', Country::NO, contact: new Contact(email: $long(50) . '@example.com')), 'recipient.contact.email'];
    }

    #[DataProvider('tooLongParties')]
    public function testSpecMaxLengthsAreEnforced(Address $recipient, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($field);
        new Consignment(new BookingProduct('5800'), self::address('S', Country::NO), $recipient, [new Package(weightInKg: 1)]);
    }

    public function testValuesAtTheLimitAreAccepted(): void
    {
        $recipient = new Address('A', str_repeat('x', 35), str_repeat('x', 35), '0150', str_repeat('x', 35), Country::NO, additionalAddressInfo: str_repeat('x', 70));

        $c = new Consignment(new BookingProduct('5800'), self::address('S', Country::NO), $recipient, [new Package(weightInKg: 1, goodsDescription: str_repeat('x', 35))]);

        self::assertSame($recipient, $c->recipient);
    }

    public function testGoodsDescriptionLongerThan35IsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('packages[0].goodsDescription');
        new Consignment(new BookingProduct('5800'), self::address('S', Country::NO), self::address('R', Country::NO), [new Package(weightInKg: 1, goodsDescription: str_repeat('x', 36))]);
    }

    public function testCustomsArticleNumberMustBe6To10Characters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CustomsDeclaration('Shampoo', 200, 'NOK', customsArticleNumber: '3305');
    }
}
