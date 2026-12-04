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

use Crakter\BringApi\Clients\Tracking\TrackingEndpoint;
use Crakter\BringApi\DefaultData\ReturnFileTypes;
use Crakter\BringApi\Entity\TrackingEntity;
use Crakter\BringApi\Exception\BringClientException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class TrackingEndpointTest extends TestCase
{
    private array $history = [];

    private function client(string $fixture): TrackingEndpoint
    {
        $json = (string) file_get_contents(dirname(__DIR__, 2).'/Data/'.$fixture);
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], $json)]));
        $stack->push(Middleware::history($this->history));

        return new TrackingEndpoint(
            (new TrackingEntity())->setQ('TESTPACKAGEDELIVERED'),
            new Authorization('api-key', 'john.doe@example.com', 'https://example.com/'),
            new Client(['handler' => $stack]),
        );
    }

    /**
     * Tracking API - Deprecation of Unauthenticated requests (13 May 2024).
     */
    public function testSendWithoutAuthorizationThrows(): void
    {
        $tracking = new TrackingEndpoint((new TrackingEntity())->setQ('TESTPACKAGEDELIVERED'));

        $this->expectException(BringClientException::class);
        $this->expectExceptionMessage('requires authentication');
        $tracking->send();
    }

    public function testSendWithIncompleteAuthorizationThrows(): void
    {
        $tracking = new TrackingEndpoint(
            (new TrackingEntity())->setQ('TESTPACKAGEDELIVERED'),
            new Authorization(null, null, 'https://example.com/'),
        );

        $this->expectException(BringClientException::class);
        $tracking->send();
    }

    /**
     * Documented endpoint: GET https://api.bring.com/tracking/api/{version}/tracking.{extension}.
     */
    public function testSendUsesDocumentedAuthenticatedUrl(): void
    {
        $tracking = $this->client('TrackingResponse.json');
        $tracking->send();

        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame(
            'https://api.bring.com/tracking/api/v2/tracking.json?q=TESTPACKAGEDELIVERED',
            (string) $request->getUri(),
        );
        $this->assertSame('john.doe@example.com', $request->getHeaderLine('X-Mybring-API-Uid'));
        $this->assertSame('api-key', $request->getHeaderLine('X-Mybring-API-Key'));
        $this->assertSame('https://example.com/', $request->getHeaderLine('X-Bring-Client-URL'));
        $this->assertSame('2', $tracking->toArray()['apiVersion']);
    }

    public function testGetLastPosition(): void
    {
        $tracking = $this->client('TrackingResponse.json');
        $tracking->send();

        $event = $tracking->getLastPosition();
        $this->assertSame('HOME OWNER', $event['recipientSignature']['name']);
    }

    /**
     * Error entries come back with HTTP 200 in consignmentSet[].error
     * ("Unsuccessful Request" example in the Tracking docs).
     */
    public function testGetLastPositionThrowsOnErrorEntry(): void
    {
        $tracking = $this->client('TrackingNotFoundResponse.json');
        $tracking->send();

        $this->expectException(BringClientException::class);
        $this->expectExceptionMessage('404: No shipments found');
        $tracking->getLastPosition();
    }

    public function testGetLastPositionWithoutEventsReturnsEmptyArray(): void
    {
        $tracking = new TrackingEndpoint();
        $tracking->setEndPoint(ReturnFileTypes::JSON);
        $tracking->setResponse(new Response(200, [], '{"apiVersion":"2","consignmentSet":[{"consignmentId":"X","packageSet":[{"eventSet":[]}]}]}'));

        $this->assertSame([], $tracking->getLastPosition());
    }
}
