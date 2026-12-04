<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Invoice;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Invoice\InvoiceApi;
use Bring\Api\Endpoint\Invoice\InvoicePdfEndpoint;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvoicePdfEndpoint::class)]
#[CoversClass(InvoiceApi::class)]
final class InvoicePdfEndpointTest extends TestCase
{
    private function api(RecordingClient $client): InvoiceApi
    {
        return new InvoiceApi(ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client, retry: false)->transport());
    }

    public function testDownloadsRawPdfBytes(): void
    {
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/pdf'], $pdf)]);

        $bytes = $this->api($client)->downloadPdf('12345678', '10158070');

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/invoicearchive/pdf/12345678/10158070.pdf', (string) $request->getUri());
        self::assertSame('application/pdf', $request->getHeaderLine('Accept'));
        self::assertSame($pdf, $bytes);
    }

    public function testPathSegmentsAreEncoded(): void
    {
        $client = new RecordingClient([new Response(200, [], '')]);

        $this->api($client)->downloadPdf('a/b', '1 2');

        self::assertSame('https://www.mybring.com/invoicearchive/pdf/a%2Fb/1%202.pdf', (string) $client->lastRequest()->getUri());
    }

    public function testErrorStatusRaisesApiException(): void
    {
        $client = new RecordingClient([new Response(403, ['Content-Type' => 'text/plain'], 'Forbidden')]);

        $this->expectException(BringApiException::class);
        $this->api($client)->downloadPdf('12345678', '10158070');
    }

    public function testRejectsEmptyInvoiceNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InvoicePdfEndpoint('12345678', '');
    }
}
