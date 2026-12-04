<?php

declare(strict_types=1);

/*
 * This file is part of the BringApi package.
 *
 * (c) Martin Madsen <crakter@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Crakter\BringApi\Clients;

use Crakter\BringApi\Entity\BookShipmentsEntity;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use Crakter\BringApi\Exception\BringClientException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class BookShipmentTest extends TestCase
{
    private $class;
    private $json;

    public function setUp(): void
    {
        $this->class = (new Booking\BookShipment());
        $this->json = file_get_contents(dirname(dirname(__DIR__)).'/Data/BookShipmentResponse.json');
        $this->class->setResponse(new Response(200, ['X-Foo' => 'Bar'], $this->json));
    }

    public function testProcessClientUrlVariables(): void
    {
        $this->assertInstanceOf(ClientsInterface::class, $this->class->processClientUrlVariables());
    }

    public function testCheckErrorsException(): void
    {
        $this->expectException(BringClientException::class);
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setResponse(new Response(200, ['X-Foo' => 'Bar'], 'test')));
        $this->class->checkErrors();
    }

    public function testCheckErrors(): void
    {
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setResponse(new Response(200, ['X-Foo' => 'Bar'], '{"q":"testing"}')));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->checkErrors());
    }

    public function testProcessEntityException(): void
    {
        $this->expectException(ApiEntityNotCorrectException::class);
        $this->assertInstanceOf(ClientsInterface::class, $this->class->processEntity());
    }

    public function testProcessEntity(): void
    {
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setApiEntity(new BookShipmentsEntity()));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->processEntity());
    }

    public function testSend(): void
    {
        $mock = new MockHandler([$this->class->getResponse()]);
        $handler = HandlerStack::create($mock);
        $client = new Client(['handler' => $handler]);
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setClient($client));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setApiEntity(new BookShipmentsEntity()));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->send());
        $this->assertJsonStringEqualsJsonString($this->json, $this->class->toJson());
    }

    /**
     * Bring stopped honouring the payload flag on 12 October 2026
     * (BOOK-INPUT-030: "Please use X-Bring-Test-Indicator HTTP header for
     * making a test booking.").
     */
    public function testSendMovesTestIndicatorToHeader(): void
    {
        $history = [];
        $request = $this->sendWith((new BookShipmentsEntity())->setTestIndicator(true), $history);

        $this->assertSame('true', $request->getHeaderLine('X-Bring-Test-Indicator'));
        $body = json_decode((string) $request->getBody(), true);
        $this->assertArrayNotHasKey('testIndicator', $body);
        $this->assertSame(1, $body['schemaVersion']);
        $this->assertSame([], $body['consignments']);
    }

    public function testSendDefaultsToTestMode(): void
    {
        $history = [];
        $request = $this->sendWith(new BookShipmentsEntity(), $history);

        $this->assertSame('true', $request->getHeaderLine('X-Bring-Test-Indicator'));
    }

    public function testSendPostsToDocumentedCreateEndpoint(): void
    {
        $history = [];
        $request = $this->sendWith(new BookShipmentsEntity(), $history);

        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.bring.com/booking/api/create', (string) $request->getUri());
    }

    public function testSendWithoutTestIndicatorOmitsHeader(): void
    {
        $history = [];
        $request = $this->sendWith((new BookShipmentsEntity())->setTestIndicator(false), $history);

        $this->assertFalse($request->hasHeader('X-Bring-Test-Indicator'));
        $this->assertArrayNotHasKey('testIndicator', json_decode((string) $request->getBody(), true));
    }

    public function testResendWithoutTestIndicatorDropsHeader(): void
    {
        $entity = new BookShipmentsEntity();
        $history = [];
        $this->sendWith($entity, $history);
        $entity->setTestIndicator(false);
        $request = $this->sendWith($entity, $history);

        $this->assertFalse($request->hasHeader('X-Bring-Test-Indicator'));
    }

    private function sendWith(BookShipmentsEntity $entity, array &$history): \Psr\Http\Message\RequestInterface
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], $this->json)]));
        $stack->push(Middleware::history($history));
        $this->class->setClient(new Client(['handler' => $stack]));
        $this->class->setApiEntity($entity);
        $this->class->send();

        return end($history)['request'];
    }
}
