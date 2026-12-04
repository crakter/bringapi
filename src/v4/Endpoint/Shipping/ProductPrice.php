<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

/**
 * One service of a Shipping Guide answer (`ProductOutputType`).
 *
 * {@see $priceWithVat}, {@see $priceWithoutVat}, {@see $vat} and
 * {@see $currency} are the price to pay: the net (agreement) price when Bring
 * returned one — it does when the request names a customer number — else
 * the list price, in both cases with the requested additional services.
 * {@see $listPrice} and {@see $netPrice} hold the full breakdown.
 */
final class ProductPrice
{
    /**
     * @param array<mixed, mixed>         $raw
     * @param string|null                 $productionCode         the code EDI bookings need for this service
     * @param list<ProductError>          $errors                 why Bring could not answer for this service
     * @param list<ProductWarning>        $warnings               why part of the answer is missing
     * @param ExpectedDelivery|null       $expectedDelivery       lead time, dates and pickup times (withExpectedDelivery)
     * @param GuiInformation|null         $guiInformation         texts and logos for the service (withGuiInformation)
     * @param list<EnvironmentalData>     $environmentalData      per transport leg (withEnvironmentalData)
     * @param list<EstimatedDeliveryTime> $estimatedDeliveryTimes per pickup point (withEstimatedDeliveryTime)
     */
    public function __construct(
        public readonly string $productId,
        public readonly ?float $priceWithVat,
        public readonly ?float $priceWithoutVat,
        public readonly ?float $vat,
        public readonly ?string $currency,
        public readonly ?int $expectedDeliveryDays,
        public readonly array $raw,
        public readonly ?PriceDetails $listPrice = null,
        public readonly ?PriceDetails $netPrice = null,
        public readonly ?string $customerNumber = null,
        public readonly ?float $shippingWeight = null,
        public readonly ?string $productionCode = null,
        public readonly array $errors = [],
        public readonly array $warnings = [],
        public readonly ?ExpectedDelivery $expectedDelivery = null,
        public readonly ?GuiInformation $guiInformation = null,
        public readonly array $environmentalData = [],
        public readonly array $estimatedDeliveryTimes = [],
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $expected = $a['expectedDelivery']['workingDays']
            ?? $a['expectedDelivery'][0]['workingDays']
            ?? null;

        $price = \is_array($a['price'] ?? null) ? $a['price'] : [];
        $listPrice = PriceDetails::fromMixed($price['listPrice'] ?? null);
        $netPrice = PriceDetails::fromMixed($price['netPrice'] ?? null);
        $chosen = $netPrice ?? $listPrice;

        if ($chosen !== null) {
            $total = $chosen->total();
            $withVat = $total?->withVat;
            $withoutVat = $total?->withoutVat;
            $vat = $total?->vat;
            $currency = $chosen->currency;
        } else {
            // Answers before the POST Shipping Guide carried the amounts flat
            // under `price`, each as {"value": …}.
            $withVat = Amount::number($price['amountWithVAT'] ?? null);
            $withoutVat = Amount::number($price['amountWithoutVAT'] ?? null);
            $vat = Amount::number($price['vat'] ?? null);
            $currency = Field::string($price['amountWithVAT']['currencyIdentificationCode'] ?? $price['currencyIdentificationCode'] ?? null);
        }

        return new self(
            productId: Field::string($a['id'] ?? $a['productId'] ?? null) ?? '',
            priceWithVat: $withVat,
            priceWithoutVat: $withoutVat,
            vat: $vat,
            currency: $currency,
            expectedDeliveryDays: Field::int($expected),
            raw: $a,
            listPrice: $listPrice,
            netPrice: $netPrice,
            customerNumber: Field::string($a['customerNumber'] ?? null),
            shippingWeight: Amount::number($a['shippingWeight'] ?? null),
            productionCode: Field::string($a['productionCode'] ?? null),
            errors: Field::list($a['errors'] ?? null, ProductError::fromArray(...)),
            warnings: Field::list($a['warnings'] ?? null, ProductWarning::fromArray(...)),
            expectedDelivery: ExpectedDelivery::fromMixed($a['expectedDelivery'] ?? null),
            guiInformation: GuiInformation::fromMixed($a['guiInformation'] ?? null),
            environmentalData: Field::list($a['environmentalData'] ?? null, EnvironmentalData::fromArray(...)),
            estimatedDeliveryTimes: Field::list($a['estimatedDeliveryTimes'] ?? null, EstimatedDeliveryTime::fromArray(...)),
        );
    }
}
