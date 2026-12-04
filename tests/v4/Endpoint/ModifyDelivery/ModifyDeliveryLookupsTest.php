<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\ModifyDelivery;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\ModifyDelivery\AllowedModificationsEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\AllowedModificationsResponse;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressPriceEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressPriceResponse;
use Bring\Api\Endpoint\ModifyDelivery\ChangeAddressRequest;
use Bring\Api\Endpoint\ModifyDelivery\CityEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ContactDataEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ContactDataResponse;
use Bring\Api\Endpoint\ModifyDelivery\CurrentRecipientAddress;
use Bring\Api\Endpoint\ModifyDelivery\CurrentRecipientAddressEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ModificationHistoryEntry;
use Bring\Api\Endpoint\ModifyDelivery\ModificationsHistoryEndpoint;
use Bring\Api\Endpoint\ModifyDelivery\ModificationsHistoryResponse;
use Bring\Api\Endpoint\ModifyDelivery\ModifyDeliveryApi;
use Bring\Api\Endpoint\ModifyDelivery\NewRecipientAddress;
use Bring\Api\Endpoint\ModifyDelivery\RecipientAddress;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/** The read-only Modify Delivery endpoints; bodies are Bring's documented examples. */
#[CoversClass(ModifyDeliveryApi::class)]
#[CoversClass(AllowedModificationsEndpoint::class)]
#[CoversClass(AllowedModificationsResponse::class)]
#[CoversClass(ChangeAddressPriceEndpoint::class)]
#[CoversClass(ChangeAddressPriceResponse::class)]
#[CoversClass(ChangeAddressRequest::class)]
#[CoversClass(CurrentRecipientAddressEndpoint::class)]
#[CoversClass(CurrentRecipientAddress::class)]
#[CoversClass(CityEndpoint::class)]
#[CoversClass(ModificationsHistoryEndpoint::class)]
#[CoversClass(ModificationsHistoryResponse::class)]
#[CoversClass(ModificationHistoryEntry::class)]
#[CoversClass(ContactDataEndpoint::class)]
#[CoversClass(ContactDataResponse::class)]
final class ModifyDeliveryLookupsTest extends TestCase
{
    private RecordingClient $client;

    public function testAllowedModificationsQueriesShipmentAndParsesCauses(): void
    {
        $api = $this->api(200, <<<'JSON'
            {
              "allowedModifications": ["MODIFY_COD", "CHANGE_ADDRESS"],
              "failureCauses": {"STOP_DELIVERY": ["PRODUCT_NOT_VALID_FOR_REQUEST"]},
              "userLang": "en"
            }
            JSON);

        $allowed = $api->allowedModifications('707262014721', 'en');

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/allowed-modification?q=707262014721&language=en', (string) $request->getUri());
        self::assertSame(['MODIFY_COD', 'CHANGE_ADDRESS'], $allowed->allowedModifications);
        self::assertTrue($allowed->isAllowed(AllowedModificationsResponse::CHANGE_ADDRESS));
        self::assertFalse($allowed->isAllowed(AllowedModificationsResponse::STOP_DELIVERY));
        self::assertSame(['PRODUCT_NOT_VALID_FOR_REQUEST'], $allowed->failureCausesFor(AllowedModificationsResponse::STOP_DELIVERY));
        self::assertSame([], $allowed->failureCausesFor(AllowedModificationsResponse::MODIFY_COD));
        self::assertSame('en', $allowed->userLang);
    }

    public function testAllowedModificationsOmitsLanguageByDefault(): void
    {
        $api = $this->api(200, '{"allowedModifications":[],"failureCauses":{}}');

        $api->allowedModifications('707262014721');

        self::assertSame('q=707262014721', $this->client->lastRequest()->getUri()->getQuery());
    }

    public function testAllowedModificationsRejectsEmptyShipmentNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AllowedModificationsEndpoint('');
    }

    public function testChangeAddressPriceUsesPathParametersAndFeedsTheRequest(): void
    {
        $api = $this->api(200, '{"currencyCode":"DKK","price":"206.25","requestType":"CHANGE_ADDRESS"}');

        $price = $api->changeAddressPrice('SHIPMENT 1', '0121');

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/changeAddress/price/SHIPMENT%201/0121', (string) $request->getUri());
        self::assertSame('DKK', $price->currencyCode);
        self::assertSame('206.25', $price->price);
        self::assertSame(206.25, $price->amount());
        self::assertSame('CHANGE_ADDRESS', $price->requestType);

        $change = ChangeAddressRequest::withPrice(
            'SHIPMENT 1',
            new NewRecipientAddress('Storgata 1', '0121', 'OSLO', 'NO'),
            new RecipientAddress('Gamleveien 2', '2212', 'KONGSVINGER', 'NO'),
            $price,
        );
        self::assertSame(206.25, $change->changeAddressFee);
        self::assertSame('DKK', $change->currencyCode);
    }

    public function testChangeAddressRequestNeedsAUsablePrice(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ChangeAddressRequest::withPrice(
            'SHIPMENT',
            new NewRecipientAddress('Storgata 1', '0121', 'OSLO', 'NO'),
            new RecipientAddress('Gamleveien 2', '2212', 'KONGSVINGER', 'NO'),
            ChangeAddressPriceResponse::fromArray([]),
        );
    }

    public function testCurrentRecipientAddressParsesDocumentedExample(): void
    {
        $api = $this->api(200, <<<'JSON'
            {
              "addressLine1": "ADDRESS_LINE_1",
              "addressLine2": "ADDRESS_LINE_2",
              "city": "CITY",
              "country": "COUNTRY",
              "countryCode": "COUNTRY_CODE",
              "postalCode": "POSTAL_CODE",
              "recipientName": "RECIPIENT_NAME"
            }
            JSON);

        $current = $api->currentRecipientAddress('SHIPMENT_NUMBER');

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/fetchChangeAddressData/SHIPMENT_NUMBER', (string) $request->getUri());
        self::assertSame('ADDRESS_LINE_1', $current->addressLine1);
        self::assertSame('ADDRESS_LINE_2', $current->addressLine2);
        self::assertSame('CITY', $current->city);
        self::assertSame('COUNTRY', $current->country);
        self::assertSame('COUNTRY_CODE', $current->countryCode);
        self::assertSame('POSTAL_CODE', $current->postalCode);
        self::assertSame('RECIPIENT_NAME', $current->recipientName);
    }

    public function testCurrentRecipientAddressBecomesTheOldAddress(): void
    {
        $current = CurrentRecipientAddress::fromArray([
            'addressLine1' => 'Gamleveien 2',
            'addressLine2' => '',
            'city' => 'KONGSVINGER',
            'countryCode' => 'NO',
            'postalCode' => '2212',
        ]);

        self::assertSame(
            ['addressLine1' => 'Gamleveien 2', 'city' => 'KONGSVINGER', 'countryCode' => 'NO', 'postalCode' => '2212'],
            $current->toRecipientAddress()->toArray(),
        );
    }

    public function testCityQueriesPostalCodeAndReadsBareStringExample(): void
    {
        $api = $this->api(200, '"OSLO"');

        self::assertSame('OSLO', $api->city('0121', Country::NO));

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/city?pnr=0121&country=NO', (string) $request->getUri());
    }

    public function testCityReadsSchemaObject(): void
    {
        self::assertSame('BERGEN', $this->api(200, '{"city":"BERGEN"}')->city('5003', 'NO'));
    }

    public function testCityIsNullWhenBringSendsNone(): void
    {
        self::assertNull($this->api(200, '')->city('9999', 'NO'));
    }

    public function testModificationsHistoryParsesDocumentedExample(): void
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/modifications-history.json');
        self::assertIsString($body);
        $api = $this->api(200, $body);

        $history = $api->modificationsHistory('CUSTOMER_NUMBER');

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/customer/CUSTOMER_NUMBER', (string) $request->getUri());
        self::assertSame('CUSTOMER_NUMBER', $history->selectCustomer);
        self::assertSame([], $history->userCustomers);
        self::assertCount(4, $history->entries);

        $cod = $history->entries[0];
        self::assertSame('MODIFY_COD', $cod->requestType);
        self::assertSame('SHIPMENT_NUMBER', $cod->shipmentNumber);
        self::assertSame('ITEM_NUMBER', $cod->packageNumber);
        self::assertSame('CREATED_TIME', $cod->createdTime);
        self::assertSame('RECIPIENT_NAME', $cod->recipientName);
        self::assertSame('SENDER_CUSTOMER_NUMBER', $cod->senderCustomerNumber);
        self::assertSame('USER_WHO_PERFORMED_THE_OPERATION', $cod->userName);
        self::assertSame(['codAmount' => 'COD_AMOUNT', 'modifyRequestType' => 'MODIFY_COD'], $cod->newValue);

        $stop = $history->entries[1];
        self::assertSame('STOP_DELIVERY', $stop->requestType);
        self::assertNull($stop->oldValue);
        self::assertNull($stop->newValue);

        self::assertSame('CHANGE_ADDRESS', $history->entries[3]->requestType);
        self::assertSame('POSTAL_CODE', $history->entries[3]->newValue['postalCode'] ?? null);
    }

    public function testContactDataParsesSchemaFields(): void
    {
        // Bring publishes no example for this endpoint; the body follows its schema.
        $api = $this->api(200, '{"recipientCountryCode":"NO","recipientEmailAddress":"email@test.com","recipientMobileNumber":"+4712345678","resultType":"SUCCESS"}');

        $contact = $api->contactData('SHIPMENT_NUMBER');

        $request = $this->client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/modify-delivery/modifications/fetchUpdateContactData/SHIPMENT_NUMBER', (string) $request->getUri());
        self::assertSame('NO', $contact->recipientCountryCode);
        self::assertSame('email@test.com', $contact->recipientEmailAddress);
        self::assertSame('+4712345678', $contact->recipientMobileNumber);
        self::assertTrue($contact->isSuccess());
        self::assertFalse(ContactDataResponse::fromArray(['resultType' => 'NOT_FOUND'])->isSuccess());
    }

    public function testContactDataShipmentUnknownToTrackingIsThrown(): void
    {
        $api = $this->api(503, '{"code":"503","message":"Shipment not found in Tracking API","resultType":"NOT_FOUND","title":"SERVICE_UNAVAILABLE"}');

        try {
            $api->contactData('SHIPMENT_NUMBER');
            self::fail('Expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(503, $e->getStatusCode());
            self::assertSame('503', $e->getErrors()[0]->code);
        }
    }

    public function testShipmentNotFoundIsThrown(): void
    {
        $api = $this->api(404, '{"code":"404","message":"No tracking details for query SHIPMENT_NUMBER","title":"NOT_FOUND"}');

        try {
            $api->allowedModifications('SHIPMENT_NUMBER');
            self::fail('Expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(404, $e->getStatusCode());
            self::assertSame('No tracking details for query SHIPMENT_NUMBER', $e->getErrors()[0]->message);
        }
    }

    private function api(int $status, string $body): ModifyDeliveryApi
    {
        $this->client = new RecordingClient([new Response($status, ['Content-Type' => 'application/json'], $body)]);

        return ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $this->client, retry: false)->modifyDelivery();
    }
}
