<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Exception;

use Bring\Api\Exception\BringApiError;
use Bring\Api\Exception\BringApiException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Error bodies below are the examples from Bring's API documentation.
 */
#[CoversClass(BringApiException::class)]
#[CoversClass(BringApiError::class)]
final class BringApiExceptionTest extends TestCase
{
    /** @return iterable<string, array{int, string, string, string}> */
    public static function documentedEnvelopes(): iterable
    {
        yield 'booking: nested per consignment, english picked' => [
            400,
            '{"consignments":[{"confirmation":null,"errors":[{"uniqueId":"6e0e1c4a","code":"BOOK-INPUT-012",'
            . '"messages":[{"lang":"no","message":"Ugyldig dato"},{"lang":"en","message":"Invalid shipping date"}],'
            . '"consignmentCorrelationId":null,"packageCorrelationId":null}]}]}',
            'BOOK-INPUT-012',
            'Invalid shipping date',
        ];
        yield 'pickup create: errors with messages list' => [
            400,
            '{"errors":[{"code":"PICKUP-001","messages":[{"lang":"en","message":"Invalid pickup date"}],"uniqueId":"x"}]}',
            'PICKUP-001',
            'Invalid pickup date',
        ];
        yield 'pickup modify/cancel' => [
            404,
            '{"status":"FAILED","error":{"message":"Booking not found"}}',
            '',
            'Booking not found',
        ];
        yield 'pickup options' => [
            400,
            '{"validationErrors":[{"code":"INVALID_TYPE","message":"Unknown type","field":"type"}]}',
            'INVALID_TYPE',
            'Unknown type',
        ];
        yield 'shipping guide' => [
            400,
            '{"fieldErrors":[{"code":"INVALID_ARGUMENT","message":"Consignment details missing","field":""}]}',
            'INVALID_ARGUMENT',
            'Consignment details missing',
        ];
        yield 'pickup point' => [
            400,
            '{"code":400,"parameterErrors":[{"parameter":"countryCode","error":"must be 2 digits"}]}',
            '',
            'must be 2 digits',
        ];
        yield 'tracking' => [
            404,
            '{"apiVersion":"2","consignmentSet":[{"error":{"code":404,"message":"No shipments found"}}]}',
            '404',
            'No shipments found',
        ];
        yield 'order management' => [
            400,
            '{"responsePropertiesType":{"errorType":{"description":"Order not found","errorCodeType":"OM_INPUT_001"}},"statusType":"FAILED"}',
            'OM_INPUT_001',
            'Order not found',
        ];
        yield 'order management: get order (sic key)' => [
            400,
            '{"ResponsePropertiescgaran":{"DateAndTimes":{"subClass":"RESPONSE_DATE","value":"2026-12-01T15:10:32.19+01:00"},'
            . '"errorType":{"description":"Access is denied to read this order","errorCodeType":"OM_STATE_004"},"locale":"en","schemaVersion":1}}',
            'OM_STATE_004',
            'Access is denied to read this order',
        ];
        yield 'modify delivery: wrapped in body' => [
            400,
            '{"body":{"code":"400","message":"There is problem accessing address book","title":"BAD_REQUEST"},"headers":{},"status":"BAD_REQUEST"}',
            '400',
            'There is problem accessing address book',
        ];
        yield 'modify delivery' => [
            412,
            '{"code":"412","message":"Shipment is no longer eligible for modification.","title":"PRECONDITION_FAILED"}',
            '412',
            'Shipment is no longer eligible for modification.',
        ];
        yield 'address: single object' => [
            400,
            '{"code":"INVALID_COUNTRY","description":"The provided country code is not supported"}',
            'INVALID_COUNTRY',
            'The provided country code is not supported',
        ];
        yield 'postal code: list of codes' => [
            400,
            '["INVALID_POSTAL_CODE_COUNTRY"]',
            'INVALID_POSTAL_CODE_COUNTRY',
            'INVALID_POSTAL_CODE_COUNTRY',
        ];
        yield 'event cast' => [
            409,
            '{"reason":"Webhook already exists","status":409,"uuid":"abc"}',
            '409',
            'Webhook already exists',
        ];
        yield 'event cast: uuid and status only' => [
            400,
            '{"uuid":"9ad182","status":"400"}',
            '400',
            '',
        ];
        yield 'generic errors with description' => [
            401,
            '{"errors":[{"code":"UNAUTHORIZED","description":"Invalid API key"}]}',
            'UNAUTHORIZED',
            'Invalid API key',
        ];
    }

    #[DataProvider('documentedEnvelopes')]
    public function testParsesDocumentedErrorEnvelopes(int $status, string $body, string $code, string $message): void
    {
        $e = BringApiException::fromResponse(new Response($status, ['Content-Type' => 'application/json'], $body));

        self::assertSame($status, $e->getStatusCode());
        self::assertNotSame([], $e->getErrors());
        self::assertSame($code, $e->getErrors()[0]->code);
        self::assertSame($message, $e->getErrors()[0]->message);
    }

    public function testKeepsBookingErrorIdAndFieldDetails(): void
    {
        $e = BringApiException::fromResponse(new Response(400, ['Content-Type' => 'application/json'], '{"consignments":[{"errors":['
            . '{"uniqueId":"u-1","code":"BOOK-INPUT-012","messages":[{"lang":"en","message":"Invalid date"}]},'
            . '{"uniqueId":"u-2","code":"BOOK-INPUT-030","messages":[{"lang":"en","message":"Use the header"}]}]}]}'));

        self::assertCount(2, $e->getErrors());
        self::assertSame('u-1', $e->getErrors()[0]->uniqueId);
        self::assertSame('BOOK-INPUT-030', $e->getErrors()[1]->code);

        $sg = BringApiException::fromResponse(new Response(400, [], '{"fieldErrors":[{"code":"X","message":"m","field":"consignments[0].packages"}]}'));
        self::assertSame('consignments[0].packages', $sg->getErrors()[0]->field);

        $ec = BringApiException::fromResponse(new Response(409, [], '{"uuid":"023036","status":"409","reason":"Webhook Subscription already exists."}'));
        self::assertSame('023036', $ec->getErrors()[0]->uniqueId);
    }
}
