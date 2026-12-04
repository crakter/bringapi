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

use Crakter\BringApi\Clients\Tracking\SignatureTracking;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class SignatureTrackingTest extends TestCase
{
    /**
     * The Tracking docs only give the relative link
     * (eventSet[].recipientSignature.linkToImage); it is resolved against
     * the Tracking API base URL.
     */
    public function testSendResolvesDocumentedRelativeLink(): void
    {
        $tracking = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/Data/TrackingResponse.json'), true);
        $link = $tracking['consignmentSet'][0]['packageSet'][0]['eventSet'][0]['recipientSignature']['linkToImage'];

        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'image/png'], 'PNG')]));
        $stack->push(Middleware::history($history));

        (new SignatureTracking(null, new Authorization('api-key', 'john.doe@example.com', 'https://example.com/'), new Client(['handler' => $stack])))
            ->setReturnPng()
            ->setSignatureLink($link)
            ->send();

        $request = $history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame(
            'https://api.bring.com/tracking/api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName',
            (string) $request->getUri(),
        );
        $this->assertSame('api-key', $request->getHeaderLine('X-Mybring-API-Key'));
    }
}
