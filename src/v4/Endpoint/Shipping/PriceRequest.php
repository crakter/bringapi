<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Shipping;

use Bring\Api\Enum\AdditionalService;
use Bring\Api\Enum\Country;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\Product;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * One consignment for the Shipping Guide, `POST /shippingguide/api/v2/products`
 * (https://developer.bring.com/api/shipping-guide_2/).
 *
 * The price, delivery-time and products endpoints all send this request; they
 * differ only in which `with*` flag they force on. The DTO is immutable, so it
 * can be cached and re-used.
 */
final class PriceRequest
{
    /**
     * @param list<Product>           $products             at least one: Bring prices only the services asked for
     * @param list<AdditionalService> $additional
     * @param array<int, array{weightInGrams:int|float, length?:int|float, width?:int|float, height?:int|float, volume?:int|float, volumeSpecial?:bool, nonStackable?:bool, numberOfPallets?:int, loadMeter?:int|float}> $packages
     *        at least one; weight in grams, dimensions in cm, volume in dm³. Cargo services (5100, 5300,
     *        9100) need the weight and one of volume, loadMeter, the dimensions or numberOfPallets.
     * @param int|null                $numberOfAlternativeDeliveryDates alternative delivery dates to suggest, 0-9 (needs withExpectedDelivery)
     * @param bool                    $withEstimatedDeliveryTime        arrival time window at the pickup point, for the services that have one
     * @param bool                    $withEnvironmentalData            fossil-free/electric share per transport leg
     * @param bool                    $withRewards                      Posten Fordeler points, for some services delivered in Norway
     * @param string|null             $customerNumber                   Mybring API customer number, sent with every product: Bring then
     *                                                                  returns the net (agreement) price as well. A request with
     *                                                                  services of different families needs one PriceRequest per family.
     * @param string|null             $addressLine                      recipient street and number; lead times can depend on the address
     * @param string|null             $toCity                           recipient city
     * @param string|null             $pickupPointId                    the pickup point the consignment goes to (parcel services)
     * @param list<string>            $pickupPoints                     pickup point ids to estimate the arrival time at (withEstimatedDeliveryTime)
     * @param list<string>            $dangerousGoods                   ADR UN numbers of dangerous goods in the consignment
     */
    public function __construct(
        public readonly Country $fromCountry,
        public readonly string $fromPostalCode,
        public readonly Country $toCountry,
        public readonly string $toPostalCode,
        public readonly array $packages,
        public readonly array $products = [],
        public readonly array $additional = [],
        public readonly ?Language $language = null,
        public readonly ?string $clientId = null,
        public readonly ?\DateTimeInterface $shippingDate = null,
        public readonly bool $withPrice = true,
        public readonly bool $withExpectedDelivery = false,
        public readonly bool $withGuiInformation = false,
        public readonly bool $edi = false,
        public readonly bool $postingAtPostOffice = false,
        public readonly ?string $pid = null,
        public readonly ?int $numberOfAlternativeDeliveryDates = null,
        public readonly bool $withEstimatedDeliveryTime = false,
        public readonly bool $withEnvironmentalData = false,
        public readonly bool $withRewards = false,
        public readonly ?string $customerNumber = null,
        public readonly ?string $addressLine = null,
        public readonly ?string $toCity = null,
        public readonly ?string $pickupPointId = null,
        public readonly array $pickupPoints = [],
        public readonly array $dangerousGoods = [],
    ) {
        if ($products === []) {
            // Bring answers 400 "Product id is mandatory on each consignment."
            throw new InvalidArgumentException('PriceRequest: at least one product must be provided.');
        }
        if ($packages === []) {
            throw new InvalidArgumentException('PriceRequest: at least one package must be provided.');
        }
        foreach ($packages as $i => $pkg) {
            if ($pkg['weightInGrams'] <= 0) {
                throw new InvalidArgumentException(sprintf('PriceRequest: packages[%d].weightInGrams must be positive.', $i));
            }
        }
        if ($numberOfAlternativeDeliveryDates !== null && ($numberOfAlternativeDeliveryDates < 0 || $numberOfAlternativeDeliveryDates > 9)) {
            // Bring answers 400 "Number of alternative delivery dates must be less than 10".
            throw new InvalidArgumentException('PriceRequest: numberOfAlternativeDeliveryDates must be between 0 and 9.');
        }
        if ($fromPostalCode === '' || $toPostalCode === '') {
            throw new InvalidArgumentException('PriceRequest: postal codes must not be empty.');
        }
    }

    /**
     * Languages the POST body's `language` field accepts. Finnish is not one
     * of them, so a Finnish request leaves the field out and Bring answers in
     * its default (Norwegian).
     */
    private const BODY_LANGUAGES = ['NO', 'SV', 'DA', 'EN'];

    /**
     * The JSON body for `POST /shippingguide/api/v2/products`, the Shipping
     * Guide request Bring documents. Every package is its own entry in
     * `consignments[0].packages`, so a request of three packages is priced as
     * three packages.
     *
     * `clientId` and `pid` have no field in the POST body and are not sent.
     *
     * @param bool|null $withPrice            overrides {@see $withPrice} (the price endpoint forces it on)
     * @param bool|null $withExpectedDelivery overrides {@see $withExpectedDelivery} (the delivery-time endpoint forces it on)
     *
     * @return array<string, mixed>
     */
    public function toJsonBody(?bool $withPrice = null, ?bool $withExpectedDelivery = null): array
    {
        $packages = [];
        foreach (array_values($this->packages) as $i => $pkg) {
            // The schema types weight, dimensions, volume and load meters as
            // numbers, so decimals are sent as they are.
            $package = ['id' => (string) ($i + 1), 'grossWeight' => $pkg['weightInGrams']];
            foreach (['length', 'width', 'height', 'volume', 'volumeSpecial', 'nonStackable', 'numberOfPallets', 'loadMeter'] as $field) {
                if (isset($pkg[$field])) {
                    $package[$field] = $pkg[$field];
                }
            }
            $packages[] = $package;
        }

        $consignment = [
            'id' => '1',
            'fromCountryCode' => $this->fromCountry->value,
            'fromPostalCode' => $this->fromPostalCode,
            'toCountryCode' => $this->toCountry->value,
            'toPostalCode' => $this->toPostalCode,
            'packages' => $packages,
            // Shipping Guide v2 prices by Bring's service code, which for the
            // parcel families depends on the route (5800 in Norway, 0340
            // cross-border, ...).
            'products' => array_map(
                fn (Product $p): array => $this->customerNumber === null
                    ? ['id' => $p->codeFor($this->fromCountry, $this->toCountry)]
                    : ['id' => $p->codeFor($this->fromCountry, $this->toCountry), 'customerNumber' => $this->customerNumber],
                $this->products,
            ),
        ];
        if ($this->addressLine !== null) {
            $consignment['addressLine'] = $this->addressLine;
        }
        if ($this->toCity !== null) {
            $consignment['toCity'] = $this->toCity;
        }
        if ($this->pickupPointId !== null) {
            $consignment['pickupPointId'] = $this->pickupPointId;
        }
        if ($this->pickupPoints !== []) {
            $consignment['pickupPoints'] = array_map(static fn (string $id): array => ['id' => $id], $this->pickupPoints);
        }
        if ($this->dangerousGoods !== []) {
            $consignment['dangerousGoods'] = ['unNumbers' => $this->dangerousGoods];
        }
        if ($this->additional !== []) {
            $consignment['additionalServices'] = array_map(
                static fn (AdditionalService $a): array => ['id' => $a->shippingGuideCode()],
                $this->additional,
            );
        }
        if ($this->shippingDate !== null) {
            $consignment['shippingDate'] = [
                'year' => $this->shippingDate->format('Y'),
                'month' => $this->shippingDate->format('n'),
                'day' => $this->shippingDate->format('j'),
                'hour' => $this->shippingDate->format('G'),
                'minute' => $this->shippingDate->format('i'),
            ];
        }

        $body = ['consignments' => [$consignment]];
        if ($this->language !== null && \in_array(strtoupper($this->language->value), self::BODY_LANGUAGES, true)) {
            $body['language'] = strtoupper($this->language->value);
        }
        $body['withPrice'] = $withPrice ?? $this->withPrice;
        $body['withExpectedDelivery'] = $withExpectedDelivery ?? $this->withExpectedDelivery;
        $body['withGuiInformation'] = $this->withGuiInformation;
        $body['edi'] = $this->edi;
        $body['postingAtPostoffice'] = $this->postingAtPostOffice;
        if ($this->numberOfAlternativeDeliveryDates !== null) {
            $body['numberOfAlternativeDeliveryDates'] = $this->numberOfAlternativeDeliveryDates;
        }
        $body['withEstimatedDeliveryTime'] = $this->withEstimatedDeliveryTime;
        $body['withEnvironmentalData'] = $this->withEnvironmentalData;
        $body['withRewards'] = $this->withRewards;

        return $body;
    }

    /**
     * Query parameters for the old GET form of the Shipping Guide.
     *
     * @deprecated Bring documents only `POST /shippingguide/api/v2/products`, and
     *             the GET form priced a multi-package request as one package
     *             whichever way the packages were written. The endpoints send
     *             {@see toJsonBody()} now; this is kept for callers that built
     *             their own URL from it.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $q = [
            'fromCountry' => $this->fromCountry->value,
            'fromPostalCode' => $this->fromPostalCode,
            'toCountry' => $this->toCountry->value,
            'toPostalCode' => $this->toPostalCode,
        ];

        // Shipping Guide v2 addresses each package by an index *suffix* on the
        // parameter name (weightInGrams0, length0, ..., weightInGrams1, ...) —
        // not by a repeated bare key. A repeated `weightInGrams` is collapsed to
        // a single value server-side, so every multi-package request was priced
        // as one package. A lone package keeps the unsuffixed names, which is
        // what the API documents for the single-package case.
        $packages = array_values($this->packages);
        $multiple = \count($packages) > 1;
        foreach ($packages as $i => $pkg) {
            $suffix = $multiple ? (string) $i : '';
            $q['weightInGrams'.$suffix] = (int) $pkg['weightInGrams'];
            if (isset($pkg['length'])) {
                $q['length'.$suffix] = (int) $pkg['length'];
            }
            if (isset($pkg['width'])) {
                $q['width'.$suffix] = (int) $pkg['width'];
            }
            if (isset($pkg['height'])) {
                $q['height'.$suffix] = (int) $pkg['height'];
            }
        }

        if ($this->products !== []) {
            $q['product'] = array_map(
                fn (Product $p): string => $p->codeFor($this->fromCountry, $this->toCountry),
                $this->products,
            );
        }
        if ($this->additional !== []) {
            $q['additional'] = array_map(static fn (AdditionalService $a): string => $a->shippingGuideCode(), $this->additional);
        }
        if ($this->language !== null) {
            $q['language'] = $this->language->value;
        }
        if ($this->clientId !== null) {
            $q['clientId'] = $this->clientId;
        }
        if ($this->shippingDate !== null) {
            $q['shippingDate'] = $this->shippingDate->format('d.m.Y');
            $q['shippingTime'] = $this->shippingDate->format('H:i');
        }
        $q['withPrice'] = $this->withPrice ? 'true' : 'false';
        $q['withExpectedDelivery'] = $this->withExpectedDelivery ? 'true' : 'false';
        $q['withGuiInformation'] = $this->withGuiInformation ? 'true' : 'false';
        if ($this->edi) {
            $q['edi'] = 'true';
        }
        if ($this->postingAtPostOffice) {
            $q['postingAtPostOffice'] = 'true';
        }
        if ($this->pid !== null) {
            $q['pid'] = $this->pid;
        }

        return $q;
    }
}
