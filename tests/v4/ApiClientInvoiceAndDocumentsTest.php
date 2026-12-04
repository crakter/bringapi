<?php

declare(strict_types=1);

namespace Bring\Api\Tests;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiClient::class)]
final class ApiClientInvoiceAndDocumentsTest extends TestCase
{
    public function testInvoiceAndDocumentsFacadesSendThroughTheClient(): void
    {
        $client = new RecordingClient([
            new Response(200, [], '{"invoices":[],"status":"OK"}'),
            new Response(200, [], '{"documents":[]}'),
        ]);
        $bring = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        self::assertCount(0, $bring->invoice()->listInvoices('12345678'));
        self::assertCount(0, $bring->documents()->search('12345678', packageNumber: '370123456789'));

        self::assertSame('www.mybring.com', $client->requests[0]->getUri()->getHost());
        self::assertSame('/invoicearchive/api/invoices/12345678.json', $client->requests[0]->getUri()->getPath());
        self::assertSame('/document-search/api/v1/search/12345678', $client->requests[1]->getUri()->getPath());
        self::assertSame('me@example.com', $client->requests[1]->getHeaderLine('X-Mybring-API-Uid'));
    }
}
