<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\EventCast;

use Bring\Api\Endpoint\EventCast\WebhookEvent;
use Bring\Api\Endpoint\EventCast\WebhookReceiver;
use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Exception\WebhookVerificationException;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(WebhookReceiver::class)]
#[CoversClass(WebhookEvent::class)]
#[CoversClass(WebhookVerificationException::class)]
final class WebhookReceiverTest extends TestCase
{
    public function testParsesTheDocumentedCallback(): void
    {
        $event = WebhookReceiver::parse(self::callbackBody());

        self::assertSame('IN_TRANSIT', $event->status);
        self::assertSame(TrackingEventStatus::IN_TRANSIT, $event->eventStatus());
        self::assertSame('ad84cbca-2e89-43e0-a301-a8d5d7fe7804', $event->id);
        self::assertSame('SHIPMENTNUMBER', $event->shipment);
        self::assertSame('TESTPACKAGEDELIVERED', $event->package);
        self::assertEquals(new \DateTimeImmutable('2019-03-16T14:58:48+00:00'), $event->created);
        self::assertEquals(new \DateTimeImmutable('2019-03-16T14:58:49+00:00'), $event->pushed);
        self::assertNull($event->correlationId);
    }

    public function testReceivesARequestWithTheSecretHeader(): void
    {
        $receiver = new WebhookReceiver('x-webhook-secret', 's3cret');

        $event = $receiver->receive(self::request(['X-Webhook-Secret' => 's3cret', 'X-bring-Correlation' => 'xA3n7']));

        self::assertSame('SHIPMENTNUMBER', $event->shipment);
        self::assertSame('xA3n7', $event->correlationId);
    }

    /** @return iterable<string, array{array<string, string|list<string>>}> */
    public static function unauthenticRequests(): iterable
    {
        yield 'missing header' => [[]];
        yield 'wrong value' => [['x-webhook-secret' => 's3cre']];
        yield 'empty value' => [['x-webhook-secret' => '']];
        yield 'header sent twice' => [['x-webhook-secret' => ['s3cret', 's3cret']]];
    }

    /** @param array<string, string|list<string>> $headers */
    #[DataProvider('unauthenticRequests')]
    public function testRejectsARequestWithoutTheSecret(array $headers): void
    {
        $receiver = new WebhookReceiver('x-webhook-secret', 's3cret');
        $request = self::request($headers);

        self::assertFalse($receiver->isAuthentic($request));
        $this->expectException(WebhookVerificationException::class);
        $receiver->receive($request);
    }

    public function testWithoutASecretEveryRequestIsAccepted(): void
    {
        $receiver = new WebhookReceiver();

        self::assertTrue($receiver->isAuthentic(self::request([])));
        self::assertSame('IN_TRANSIT', $receiver->receive(self::request([]))->status);
    }

    public function testSecretNeedsBothNameAndValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new WebhookReceiver('x-webhook-secret');
    }

    public function testEmptySecretIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new WebhookReceiver('x-webhook-secret', '');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidBodies(): iterable
    {
        yield 'not json' => ['<html>'];
        yield 'a list' => ['[{"status":"DELIVERED"}]'];
        yield 'no status' => ['{"shipment":"SHIPMENTNUMBER"}'];
    }

    #[DataProvider('invalidBodies')]
    public function testRejectsBodiesThatAreNotACallback(string $body): void
    {
        $this->expectException(InvalidArgumentException::class);
        WebhookReceiver::parse($body);
    }

    /** @param array<string, string|list<string>> $headers */
    private static function request(array $headers): ServerRequest
    {
        return new ServerRequest(
            'POST',
            'https://example.com/callback/Webhook',
            ['Content-Type' => 'application/json', ...$headers],
            self::callbackBody(),
        );
    }

    private static function callbackBody(): string
    {
        $body = file_get_contents(__DIR__ . '/Fixtures/callback.json');
        self::assertIsString($body);

        return $body;
    }
}
