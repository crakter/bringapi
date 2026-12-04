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

use Crakter\BringApi\Entity\ApiEntityBase;
use Crakter\BringApi\Entity\ApiEntityInterface;
use Crakter\BringApi\Entity\OrderPickupsEntity as RealOrderPickupsEntity;
use Crakter\BringApi\Exception\ApiEntityNotCorrectException;
use Crakter\BringApi\Exception\BringClientException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class OrderPickupTest extends TestCase
{
    private $class;
    private $json;

    public function setUp(): void
    {
        $this->class = (new Booking\OrderPickup());
        $this->json = file_get_contents(dirname(dirname(__DIR__)).'/Data/OrderPickupsResponse.json');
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
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setApiEntity(new OrderPickupsEntity()));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->processEntity());
    }

    public function testSend(): void
    {
        $mock = new MockHandler([$this->class->getResponse()]);
        $handler = HandlerStack::create($mock);
        $client = new Client(['handler' => $handler]);
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setClient($client));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->setApiEntity(new OrderPickupsEntity()));
        $this->assertInstanceOf(ClientsInterface::class, $this->class->send());
        $this->assertJsonStringEqualsJsonString($this->json, $this->class->toJson());
    }

    /**
     * Bring stopped honouring the payload flag on 12 October 2026 (Pickup API
     * updates: "Use the dedicated HTTP header (X-Bring-Test-Indicator)").
     */
    public function testSendMovesTestIndicatorToHeader(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], $this->json)]));
        $stack->push(Middleware::history($history));
        $this->class->setClient(new Client(['handler' => $stack]));
        $this->class->setApiEntity((new RealOrderPickupsEntity())->setTestIndicator(true));
        $this->class->send();

        $request = $history[0]['request'];
        $this->assertSame('true', $request->getHeaderLine('X-Bring-Test-Indicator'));
        $this->assertArrayNotHasKey('testIndicator', json_decode((string) $request->getBody(), true));
    }

    public function testSendInProductionOmitsHeader(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], $this->json)]));
        $stack->push(Middleware::history($history));
        $this->class->setClient(new Client(['handler' => $stack]));
        $this->class->setApiEntity((new RealOrderPickupsEntity())->setTestIndicator(false));
        $this->class->send();

        $request = $history[0]['request'];
        $this->assertFalse($request->hasHeader('X-Bring-Test-Indicator'));
        $this->assertArrayNotHasKey('testIndicator', json_decode((string) $request->getBody(), true));
    }
}

class OrderPickupsEntity extends ApiEntityBase implements ApiEntityInterface
{
}
