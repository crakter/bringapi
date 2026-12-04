<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\CustomerInfo;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\CustomerInfo\CustomerInfoApi;
use Bring\Api\Endpoint\CustomerInfo\CustomersResponse;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CustomerInfoApi::class)]
#[CoversClass(CustomersResponse::class)]
final class CustomerInfoApiTest extends TestCase
{
    /** "Customer Response" example of the Customer Info API OpenAPI document. */
    public const SPEC_EXAMPLE = <<<'JSON'
        {"customers":[
          {"name":"Demo customer (00000000005)","customerNumber":"5","countryCode":"NO","products":["3570","3584","4850","5000","5600","5800","9000","9300","9600","BUSINESS_HALFPALLET","BUSINESS_PALLET","BUSINESS_PARCEL","BUSINESS_PARCEL_BULK","BUSINESS_QUARTERPALLET","HOME_DELIVERY_PARCEL","PICKUP_PARCEL","PICKUP_PARCEL_BULK","0344"]},
          {"name":"Demo customer (00000000006)","customerNumber":"6","countryCode":"SE","products":["BUSINESS_HALFPALLET","BUSINESS_PALLET","BUSINESS_PARCEL","BUSINESS_PARCEL_BULK","BUSINESS_QUARTERPALLET","HOME_DELIVERY_PARCEL","PICKUP_PARCEL","PICKUP_PARCEL_BULK","0344"]}
        ]}
        JSON;

    public function testCustomersGetsTheCustomerInfoApiAndParsesEveryField(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::SPEC_EXAMPLE)]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k', 'https://example.com'), $client);

        $resp = (new CustomerInfoApi($api->transport()))->customers();

        $req = $client->lastRequest();
        self::assertSame('GET', $req->getMethod());
        self::assertSame('https://api.bring.com/customer-info/customers', (string) $req->getUri());

        self::assertCount(2, $resp->customers);
        $first = $resp->customers[0];
        self::assertSame('5', $first->customerNumber);
        self::assertSame('Demo customer (00000000005)', $first->name);
        self::assertSame('NO', $first->countryCode);
        self::assertCount(18, $first->products);
        self::assertTrue($first->hasProduct('5800'));
        self::assertFalse($resp->customers[1]->hasProduct('5800'));
        self::assertSame('SE', $resp->customers[1]->countryCode);
    }
}
