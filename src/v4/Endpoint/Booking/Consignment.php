<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Dto\Address;
use Bring\Api\Dto\Package;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * One consignment of a booking (the Booking API's "consignment" schema).
 * Everything after $packages is optional; use named arguments.
 */
final class Consignment
{
    /**
     * When the consignment is ready to be transported. Bring requires it
     * (BOOK-INPUT-012 "Shipping date and time must be provided"); when the
     * constructor gets null it is set to the moment of construction.
     */
    public readonly \DateTimeInterface $shippingDateTime;

    /**
     * @param list<Package>           $packages
     * @param \DateTimeInterface|null $shippingDateTime defaults to now
     * @param Address|null            $importer         parties.importer, see customs information
     * @param Address|null            $exporter         parties.exporter, see customs information
     * @param BookingPickupPoint|null $pickupPoint      parties.pickupPoint: where the recipient collects
     *                                                  (pickup parcel services such as 5800, 0340, 0342, 0344)
     * @param Address|null            $returnTo         parties.returnTo: return address printed on the label
     *                                                  (Home mailbox Parcel only)
     * @param Address|null            $consignor        parties.consignor (Cargo International)
     * @param Address|null            $consignee        parties.consignee (Cargo International)
     * @param Product|string|null     $returnProduct    returnProduct.id: book a return shipment along with
     *                                                  this one (free return of parcels)
     * @param bool|null               $generateQrCodes  QR codes in addition to the label, for services that offer them
     * @param string|null             $consolidatedShipmentId references.consolidatedShipmentId: groups shipments
     *                                                  (e.g. VOEC), at most 35 characters
     * @param \DateTimeInterface|null $customerSpecifiedDeliveryDateTime preferred delivery date/time (5600, Supply Base Logistics)
     * @param TimeWindow|null         $customerSpecifiedDelivery  delivery window picked from the Shipping Guide's alternatives
     * @param TimeWindow|null         $customerSpecifiedDispatch  customer specified dispatch start/end
     */
    public function __construct(
        public readonly BookingProduct $product,
        public readonly Address $sender,
        public readonly Address $recipient,
        public readonly array $packages,
        public readonly ?string $correlationId = null,
        ?\DateTimeInterface $shippingDateTime = null,
        public readonly ?CustomsInformation $customsInformation = null,
        public readonly ?Address $importer = null,
        public readonly ?Address $exporter = null,
        public readonly ?BookingPickupPoint $pickupPoint = null,
        public readonly ?Address $returnTo = null,
        public readonly ?Address $consignor = null,
        public readonly ?Address $consignee = null,
        public readonly Product|string|null $returnProduct = null,
        public readonly ?bool $generateQrCodes = null,
        public readonly ?string $consolidatedShipmentId = null,
        public readonly ?\DateTimeInterface $customerSpecifiedDeliveryDateTime = null,
        public readonly ?TimeWindow $customerSpecifiedDelivery = null,
        public readonly ?TimeWindow $customerSpecifiedDispatch = null,
        public readonly ?\DateTimeInterface $customerSpecifiedDispatchDateTime = null,
    ) {
        $this->shippingDateTime = $shippingDateTime ?? new \DateTimeImmutable();
        if ($consolidatedShipmentId !== null && mb_strlen($consolidatedShipmentId) > 35) {
            throw new InvalidArgumentException('Consignment: consolidatedShipmentId must be at most 35 characters.');
        }
        if ($returnProduct === '') {
            throw new InvalidArgumentException('Consignment: returnProduct must not be empty.');
        }
        $parties = [
            'sender' => $sender,
            'recipient' => $recipient,
            'importer' => $importer,
            'exporter' => $exporter,
            'returnTo' => $returnTo,
            'consignor' => $consignor,
            'consignee' => $consignee,
        ];
        foreach ($parties as $role => $party) {
            if ($party !== null) {
                self::assertPartyLengths($role, $party);
            }
        }
        foreach ($packages as $i => $package) {
            self::assertMaxLength(sprintf('packages[%d].goodsDescription', $i), $package->goodsDescription, 35);
        }
    }

    /**
     * Field limits of the Booking API's DtoParty and contact schemas; Bring
     * rejects longer values with BOOK-INPUT-105..113.
     */
    private static function assertPartyLengths(string $role, Address $party): void
    {
        self::assertMaxLength($role . '.addressLine', $party->addressLine, 35);
        self::assertMaxLength($role . '.addressLine2', $party->addressLine2, 35);
        self::assertMaxLength($role . '.city', $party->city, 35);
        self::assertMaxLength($role . '.reference', $party->reference, 35);
        self::assertMaxLength($role . '.additionalAddressInfo', $party->additionalAddressInfo, 70);
        self::assertMaxLength($role . '.vatNumber', $party->vatNumber, 30);
        self::assertMaxLength($role . '.contact.email', $party->contact?->email, 60);
    }

    private static function assertMaxLength(string $field, ?string $value, int $max): void
    {
        if ($value !== null && mb_strlen($value) > $max) {
            throw new InvalidArgumentException(sprintf('Consignment: %s must be at most %d characters.', $field, $max));
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $a = [
            'shippingDateTime' => $this->shippingDateTime->format(\DateTimeInterface::ATOM),
            'product' => $this->product->toArray($this->sender->countryCode, $this->recipient->countryCode),
            'parties' => [
                'sender' => $this->sender->toArray(),
                'recipient' => $this->recipient->toArray(),
            ],
            'packages' => array_map(static fn (Package $p): array => $p->toArray(), $this->packages),
        ];
        $parties = [
            'consignor' => $this->consignor,
            'consignee' => $this->consignee,
            'importer' => $this->importer,
            'exporter' => $this->exporter,
            'returnTo' => $this->returnTo,
        ];
        foreach ($parties as $role => $party) {
            if ($party !== null) {
                $a['parties'][$role] = $party->toArray();
            }
        }
        if ($this->pickupPoint !== null) {
            $a['parties']['pickupPoint'] = $this->pickupPoint->toArray();
        }
        if ($this->correlationId !== null) {
            $a['correlationId'] = $this->correlationId;
        }
        if ($this->customsInformation !== null) {
            $a['customsInformation'] = $this->customsInformation->toArray();
        }
        if ($this->returnProduct !== null) {
            $a['returnProduct'] = [
                // The return travels from the recipient back to the sender.
                'id' => $this->returnProduct instanceof Product
                    ? $this->returnProduct->codeFor($this->recipient->countryCode, $this->sender->countryCode)
                    : $this->returnProduct,
            ];
        }
        if ($this->generateQrCodes !== null) {
            $a['generateQrCodes'] = $this->generateQrCodes;
        }
        if ($this->consolidatedShipmentId !== null) {
            $a['references'] = ['consolidatedShipmentId' => $this->consolidatedShipmentId];
        }
        if ($this->customerSpecifiedDeliveryDateTime !== null) {
            $a['customerSpecifiedDeliveryDateTime'] = $this->customerSpecifiedDeliveryDateTime->format(\DateTimeInterface::ATOM);
        }
        if ($this->customerSpecifiedDelivery !== null) {
            $a['customerSpecifiedDelivery'] = $this->customerSpecifiedDelivery->toArray();
        }
        if ($this->customerSpecifiedDispatch !== null) {
            $a['customerSpecifiedDispatch'] = $this->customerSpecifiedDispatch->toArray();
        }
        if ($this->customerSpecifiedDispatchDateTime !== null) {
            $a['customerSpecifiedDispatchDateTime'] = $this->customerSpecifiedDispatchDateTime->format(\DateTimeInterface::ATOM);
        }

        return $a;
    }
}
