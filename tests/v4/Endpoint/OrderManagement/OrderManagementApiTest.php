<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\OrderManagement;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\OrderManagement\GetOrderEndpoint;
use Bring\Api\Endpoint\OrderManagement\OrderDateTime;
use Bring\Api\Endpoint\OrderManagement\OrderItem;
use Bring\Api\Endpoint\OrderManagement\OrderManagementApi;
use Bring\Api\Endpoint\OrderManagement\OrderResponse;
use Bring\Api\Endpoint\OrderManagement\PackagingListEndpoint;
use Bring\Api\Endpoint\OrderManagement\PackagingListResponse;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OrderManagementApi::class)]
#[CoversClass(GetOrderEndpoint::class)]
#[CoversClass(OrderResponse::class)]
#[CoversClass(OrderItem::class)]
#[CoversClass(OrderDateTime::class)]
#[CoversClass(PackagingListEndpoint::class)]
#[CoversClass(PackagingListResponse::class)]
final class OrderManagementApiTest extends TestCase
{
    public function testGetOrderParsesDocumentedOrderSet(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::fixture('get-order.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->orderManagement();

        $order = $api->getOrder('1234-4321', '1234');

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api.bring.com/po/api/v1/omorder/1234-4321/1234', (string) $request->getUri());

        self::assertSame('1234', $order->orderNumber);
        self::assertSame('Received', $order->status);
        self::assertSame('ORIGINAL', $order->updateIndicator);
        self::assertNull($order->errorCode);

        self::assertCount(4, $order->dateAndTimes);
        $requested = $order->dateAndTime('DELIVERY_DATE_REQUESTED');
        self::assertNotNull($requested);
        self::assertSame('2026-12-04T23:00:00.000Z', $requested->date);
        self::assertSame('1970-01-01T14:10:32.000Z', $requested->time);
        self::assertNull($order->dateAndTime('ACTUAL_TIME_OF_DELIVERY'));

        self::assertCount(1, $order->orderLineSets);
        self::assertCount(1, $order->items);
        $item = $order->items[0];
        self::assertSame('1', $item->articleLineId);
        self::assertSame(['CustomerItemNo' => '1235', 'VendorItemNo' => '12345', 'EAN' => 'EAN'], $item->articleIds);
        self::assertSame(10.0, $item->quantity);
        self::assertSame(0.0, $item->balanceQuantity);
        self::assertSame(500.0, $item->unitPrice);
        self::assertSame('NOK', $item->currencyCode);
        self::assertSame('description', $item->description);

        self::assertCount(2, $order->parties);
        self::assertSame('SUPPLIER', $order->parties[0]['subClass'] ?? null);
    }

    public function testGetOrderReadsErrorTypeOfResponseProperties(): void
    {
        $order = OrderResponse::fromArray([
            'ResponsePropertiescgaran' => [
                'DateAndTimes' => ['subClass' => 'RESPONSE_DATE', 'value' => '2026-12-01T15:10:32.191+01:00'],
                'errorType' => ['description' => 'Order not found', 'errorCodeType' => 'OM_INPUT_010'],
                'locale' => 'en',
                'schemaVersion' => 1,
            ],
        ]);

        self::assertNull($order->orderNumber);
        self::assertSame([], $order->items);
        self::assertSame('OM_INPUT_010', $order->errorCode);
        self::assertSame('Order not found', $order->errorDescription);
    }

    public function testGetOrderFallsBackToDatesOnTheOrder(): void
    {
        $order = OrderResponse::fromArray(['OrderSet' => ['order' => [
            'orderId' => '9',
            'dateAndTimes' => [['date' => '2026-11-30T23:00:00.000Z', 'subClass' => 'ACCEPTED_DATE']],
        ]]]);

        self::assertSame('2026-11-30T23:00:00.000Z', $order->dateAndTime('ACCEPTED_DATE')?->date);
    }

    public function testGetOrderNotFoundIsThrown(): void
    {
        $client = new RecordingClient([new Response(400, ['Content-Type' => 'application/json'], '{"ResponsePropertiescgaran":{"DateAndTimes":{"subClass":"RESPONSE_DATE","value":"2026-12-01T15:10:32.191+01:00"},"errorType":{"description":"Order not found","errorCodeType":"OM_INPUT_010"},"locale":"en","schemaVersion":1}}')]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->orderManagement();

        $this->expectException(BringApiException::class);
        $api->getOrder('1234-4321', '1234');
    }

    public function testPackagingListPostsPayloadAndReadsOkStatus(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::fixture('packaging-list-created.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->orderManagement();
        $payload = json_decode(self::fixture('packaging-list-request.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        /** @var array<string, mixed> $payload */
        $response = $api->sendPackagingList($payload);

        $request = $client->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.bring.com/po/api/v1/packaginglist', (string) $request->getUri());
        self::assertJsonStringEqualsJsonString(self::fixture('packaging-list-request.json'), (string) $request->getBody());

        self::assertTrue($response->accepted);
        self::assertSame('OK', $response->statusType);
        self::assertNull($response->errorCode);
        self::assertNull($response->errorDescription);
    }

    public function testPackagingListFailedWithHttp200IsNotAccepted(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::fixture('packaging-list-failed.json'))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->orderManagement();

        $response = $api->sendPackagingList(['customerNo' => '']);

        self::assertFalse($response->accepted);
        self::assertSame('FAILED', $response->statusType);
        self::assertSame('PO_INPUT_001', $response->errorCode);
        self::assertSame('Must provide valid customer ID', $response->errorDescription);
    }

    public function testPackagingListWithoutStatusTypeIsNotAccepted(): void
    {
        $response = PackagingListResponse::fromArray([]);

        self::assertFalse($response->accepted);
        self::assertNull($response->statusType);
    }

    public function testPackagingListBadRequestIsThrownWithBringErrorCode(): void
    {
        $failed = json_decode(self::fixture('packaging-list-failed.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($failed);
        unset($failed['statusType']);
        $client = new RecordingClient([new Response(400, ['Content-Type' => 'application/json'], json_encode($failed, JSON_THROW_ON_ERROR))]);
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->orderManagement();

        try {
            $api->sendPackagingList(['customerNo' => '']);
            self::fail('Expected BringApiException');
        } catch (BringApiException $e) {
            self::assertSame(400, $e->getStatusCode());
            self::assertSame('PO_INPUT_001', $e->getErrors()[0]->code);
        }
    }

    private static function fixture(string $name): string
    {
        $contents = file_get_contents(__DIR__ . '/Fixtures/' . $name);
        self::assertIsString($contents);

        return $contents;
    }
}
