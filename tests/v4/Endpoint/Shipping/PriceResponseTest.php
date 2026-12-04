<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Shipping;

use Bring\Api\Endpoint\Shipping\AdditionalServicePrice;
use Bring\Api\Endpoint\Shipping\Amount;
use Bring\Api\Endpoint\Shipping\EnvironmentalData;
use Bring\Api\Endpoint\Shipping\EstimatedDeliveryTime;
use Bring\Api\Endpoint\Shipping\ExpectedDelivery;
use Bring\Api\Endpoint\Shipping\GuiInformation;
use Bring\Api\Endpoint\Shipping\PriceDetails;
use Bring\Api\Endpoint\Shipping\PriceResponse;
use Bring\Api\Endpoint\Shipping\ProductError;
use Bring\Api\Endpoint\Shipping\ProductPrice;
use Bring\Api\Endpoint\Shipping\ProductWarning;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Fixtures are the response examples of Bring's Shipping Guide OpenAPI
 * document (https://api.bring.com/shippingguide/api-docs).
 */
#[CoversClass(PriceResponse::class)]
#[CoversClass(ProductPrice::class)]
#[CoversClass(PriceDetails::class)]
#[CoversClass(Amount::class)]
#[CoversClass(AdditionalServicePrice::class)]
#[CoversClass(ProductError::class)]
#[CoversClass(ProductWarning::class)]
#[CoversClass(ExpectedDelivery::class)]
#[CoversClass(GuiInformation::class)]
#[CoversClass(EnvironmentalData::class)]
#[CoversClass(EstimatedDeliveryTime::class)]
final class PriceResponseTest extends TestCase
{
    private static function product(string $fixture): ProductPrice
    {
        $decoded = json_decode((string) file_get_contents(__DIR__.'/fixtures/'.$fixture.'.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $response = PriceResponse::fromArray($decoded);
        self::assertCount(1, $response->products);

        return $response->products[0];
    }

    public function testListPrice(): void
    {
        $p = self::product('list-price');

        self::assertSame('5800', $p->productId);
        self::assertSame(185.04, $p->priceWithVat);
        self::assertSame(148.03, $p->priceWithoutVat);
        self::assertSame(37.01, $p->vat);
        self::assertSame('NOK', $p->currency);
        self::assertSame(1.0, $p->shippingWeight);
        self::assertNull($p->netPrice);
        self::assertNotNull($p->listPrice);
        self::assertSame([], $p->listPrice->additionalServices);
    }

    public function testListPriceWithAdditionalServices(): void
    {
        $p = self::product('list-price-with-vas');

        self::assertNotNull($p->listPrice);
        self::assertCount(1, $p->listPrice->additionalServices);
        $vas = $p->listPrice->additionalServices[0];
        self::assertSame('0041', $vas->id);
        self::assertSame('0041', $vas->codeFromProductionSystem);
        self::assertSame(0.0, $vas->price?->withVat);
        self::assertSame(285.96, $p->priceWithVat);
    }

    public function testTheNetPriceIsThePriceToPayAndTheListPriceIsKept(): void
    {
        $p = self::product('net-price-with-vas');

        self::assertNotNull($p->netPrice);
        self::assertNotNull($p->listPrice);
        self::assertFalse($p->netPrice->netPriceFailed);
        self::assertSame(323.46, $p->priceWithVat);
        self::assertSame(258.77, $p->priceWithoutVat);
        self::assertSame(64.69, $p->vat);
        self::assertSame(285.96, $p->netPrice->withoutAdditionalServices?->withVat);
        self::assertSame(323.46, $p->listPrice->total()?->withVat);
        self::assertSame('2012', $p->netPrice->additionalServices[0]->id);
        self::assertSame(37.5, $p->netPrice->additionalServices[0]->price?->withVat);
    }

    public function testNetPriceWinsOverAListPriceThatDiffers(): void
    {
        $p = ProductPrice::fromArray([
            'id' => '5000',
            'customerNumber' => '20012345678',
            'price' => [
                'listPrice' => [
                    'priceWithoutAdditionalServices' => ['amountWithoutVAT' => '200.00', 'vat' => '50.00', 'amountWithVAT' => '250.00'],
                    'priceWithAdditionalServices' => ['amountWithoutVAT' => '200.00', 'vat' => '50.00', 'amountWithVAT' => '250.00'],
                    'currencyCode' => 'NOK',
                ],
                'netPrice' => [
                    'priceWithoutAdditionalServices' => ['amountWithoutVAT' => '120.00', 'vat' => '30.00', 'amountWithVAT' => '150.00'],
                    'priceWithAdditionalServices' => ['amountWithoutVAT' => '120.00', 'vat' => '30.00', 'amountWithVAT' => '150.00'],
                    'currencyCode' => 'NOK',
                    'netPriceFailed' => true,
                ],
            ],
        ]);

        self::assertSame(150.0, $p->priceWithVat);
        self::assertSame(250.0, $p->listPrice?->total()?->withVat);
        self::assertTrue($p->netPrice?->netPriceFailed);
        self::assertSame('20012345678', $p->customerNumber);
    }

    public function testAServiceBringCouldNotAnswerCarriesItsErrors(): void
    {
        $p = self::product('error-customer-not-found');

        self::assertSame('5800', $p->productId);
        self::assertSame('5800', $p->productionCode);
        self::assertNull($p->priceWithVat);
        self::assertCount(1, $p->errors);
        self::assertSame('NOT_FOUND', $p->errors[0]->code);
        self::assertSame('CUSTOMER_NOT_FOUND', $p->errors[0]->errorCode);
        self::assertSame('Customer null not found', $p->errors[0]->description);
        self::assertSame([], $p->warnings);
    }

    public function testWarningsSayWhatIsMissing(): void
    {
        $p = self::product('warning-no-price-information');

        self::assertSame([], $p->errors);
        self::assertCount(1, $p->warnings);
        self::assertSame('NO_PRICE_INFORMATION', $p->warnings[0]->code);
        self::assertStringStartsWith('The service currently does not offer price information', $p->warnings[0]->description);
    }

    public function testExpectedDelivery(): void
    {
        $p = self::product('lead-time-environmental-data');

        self::assertSame('5600', $p->productionCode);
        self::assertSame(1, $p->expectedDeliveryDays);
        $d = $p->expectedDelivery;
        self::assertNotNull($d);
        self::assertSame(1, $d->workingDays);
        self::assertSame('', $d->userMessage);
        self::assertSame('16.11.2022', $d->formattedExpectedDeliveryDate);
        self::assertSame('2022-11-16 00:00 Europe/Oslo', $d->expectedDeliveryDate?->format('Y-m-d H:i e'));
        self::assertSame([['start' => '15:00', 'end' => '22:00']], $d->timeSlots);
        self::assertSame('15.11.2022 13:23', $d->formattedEarliestPickupDate);
        self::assertSame('2022-11-15 13:23', $d->earliestPickupDate?->format('Y-m-d H:i'));
        self::assertSame([], $d->alternativeDeliveryDates);
        self::assertNull($d->shippingDate);
    }

    public function testAlternativeDeliveryDates(): void
    {
        $d = self::product('alternative-delivery-dates')->expectedDelivery;

        self::assertNotNull($d);
        self::assertCount(3, $d->alternativeDeliveryDates);
        $second = $d->alternativeDeliveryDates[1];
        self::assertSame(1, $second->workingDays);
        self::assertSame('2022-11-21', $second->shippingDate?->format('Y-m-d'));
        self::assertSame('21.11.2022', $second->formattedExpectedDeliveryDate);
        self::assertSame([['start' => '17:00', 'end' => '21:00']], $second->timeSlots);
    }

    public function testEnvironmentalData(): void
    {
        $p = self::product('lead-time-environmental-data');

        self::assertCount(1, $p->environmentalData);
        $leg = $p->environmentalData[0];
        self::assertSame('LAST_MILE', $leg->transportLeg);
        self::assertTrue($leg->fossilFree);
        self::assertFalse($leg->nordicSwanEcoLabel);
        self::assertSame('Pakken leveres fossilfritt til din adresse', $leg->description);
        self::assertSame(1.0, $leg->electric);
        self::assertSame(0.0, $leg->bio);
    }

    public function testGuiInformation(): void
    {
        $gui = self::product('gui-information')->guiInformation;

        self::assertNotNull($gui);
        self::assertSame('Pakke levert hjem', $gui->displayName);
        self::assertSame('Pakke', $gui->mainDisplayCategory);
        self::assertSame('Til privatpersoner', $gui->subDisplayCategory);
        self::assertTrue($gui->trackable);
        self::assertSame('POSTEN', $gui->logo);
        self::assertSame('35', $gui->maxWeightInKgs);
        self::assertSame('', $gui->productUrl);
        self::assertSame('https://api.bring.com/shippingguide/assets/img/Environment_logo.svg', $gui->environmentalLogoUrl);
    }

    public function testEstimatedDeliveryTimes(): void
    {
        $p = self::product('estimated-arrival-time');

        self::assertCount(1, $p->estimatedDeliveryTimes);
        $at = $p->estimatedDeliveryTimes[0];
        self::assertSame('121305', $at->pickupPointId);
        self::assertSame('15:00', $at->deliveryStartTime);
        self::assertSame('18:00', $at->deliveryEndTime);
        self::assertSame('17.11.2022', $at->formattedExpectedDeliveryDate);
        self::assertSame('16.11.2022', $at->shippingDate);
        self::assertSame(1, $at->workingDays);
    }
}
