<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Documents;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Documents\Document;
use Bring\Api\Endpoint\Documents\DocumentContent;
use Bring\Api\Endpoint\Documents\DocumentFormat;
use Bring\Api\Endpoint\Documents\DocumentsApi;
use Bring\Api\Endpoint\Documents\DocumentSearchResult;
use Bring\Api\Endpoint\Documents\FetchDocumentEndpoint;
use Bring\Api\Endpoint\Documents\SearchDocumentsEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DocumentsApi::class)]
#[CoversClass(SearchDocumentsEndpoint::class)]
#[CoversClass(FetchDocumentEndpoint::class)]
#[CoversClass(DocumentSearchResult::class)]
#[CoversClass(Document::class)]
#[CoversClass(DocumentContent::class)]
final class DocumentsApiTest extends TestCase
{
    /** "Successful" search example from Bring's Documents API docs. */
    private const SEARCH_RESPONSE = <<<'JSON'
        {
          "documents": [
            {
              "customerNumber": "123456789",
              "docType": "JSON",
              "filename": "filename.json",
              "id": "4321-8765-json-4321",
              "orderDate": "2024-01-01",
              "packageNumber": "370123456789",
              "shipmentNumber": "123456789",
              "uploadedDate": "2024-01-01"
            },
            {
              "customerNumber": "123456789",
              "docType": "pdf",
              "filename": "filename.pdf",
              "id": "1234-5678-pdf-1234",
              "orderDate": "2024-01-01",
              "packageNumber": "370123456789",
              "shipmentNumber": "123456789",
              "uploadedDate": "2024-01-01"
            }
          ]
        }
        JSON;

    private function api(RecordingClient $client): DocumentsApi
    {
        return new DocumentsApi(ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->transport());
    }

    public function testSearchRequestAndDocumentedResponse(): void
    {
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], self::SEARCH_RESPONSE)]);

        $result = $this->api($client)->search(
            '123456789',
            shipmentNumber: '123456789',
            dateArchivedFrom: new \DateTimeImmutable('2024-10-01'),
            dateArchivedTo: new \DateTime('2024-10-30'),
        );

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame(
            'https://www.mybring.com/document-search/api/v1/search/123456789'
            . '?shipmentNumber=123456789&dateArchivedFrom=2024-10-01&dateArchivedTo=2024-10-30',
            (string) $request->getUri(),
        );
        self::assertSame('application/json', $request->getHeaderLine('Accept'));

        self::assertCount(2, $result);
        [$json, $pdf] = $result->documents;
        self::assertSame('4321-8765-json-4321', $json->id);
        self::assertSame('JSON', $json->docType);
        self::assertSame('filename.json', $json->filename);
        self::assertSame('123456789', $json->customerNumber);
        self::assertSame('123456789', $json->shipmentNumber);
        self::assertSame('370123456789', $json->packageNumber);
        self::assertSame('2024-01-01', $json->orderDate);
        self::assertSame('2024-01-01', $json->uploadedDate);
        self::assertNull($json->consignmentNumber);
        self::assertNull($json->customsNumber);
        self::assertSame([], $json->consignmentItemNumbers);
        self::assertTrue($json->isJson());
        self::assertSame(DocumentFormat::JSON, $json->format());
        self::assertTrue($pdf->isPdf());
        self::assertSame(DocumentFormat::PDF, $pdf->format());
    }

    public function testSearchRequiresACriterionBesidesTheCustomerNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/at least one search parameter/');
        new SearchDocumentsEndpoint('123456789');
    }

    public function testSearchIgnoresEmptyCriteria(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SearchDocumentsEndpoint('123456789', customsDeclarationNumber: '');
    }

    public function testSearchAllowsADateIntervalOfExactly100Days(): void
    {
        $endpoint = new SearchDocumentsEndpoint(
            '123456789',
            dateArchivedFrom: new \DateTimeImmutable('2024-01-01'),
            dateArchivedTo: new \DateTimeImmutable('2024-04-10'),
        );

        self::assertInstanceOf(SearchDocumentsEndpoint::class, $endpoint);
    }

    public function testSearchRejectsADateIntervalOverThe100DayMaximum(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/101 days; Bring allows at most 100/');
        new SearchDocumentsEndpoint(
            '123456789',
            dateArchivedFrom: new \DateTimeImmutable('2024-01-01'),
            dateArchivedTo: new \DateTimeImmutable('2024-04-11'),
        );
    }

    public function testSearchRejectsAnInvertedDateInterval(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SearchDocumentsEndpoint(
            '123456789',
            dateArchivedFrom: new \DateTimeImmutable('2024-02-01'),
            dateArchivedTo: new \DateTimeImmutable('2024-01-01'),
        );
    }

    public function testFetchPdf(): void
    {
        $pdf = "%PDF-1.7\n";
        $client = new RecordingClient([new Response(200, ['Content-Type' => 'application/pdf'], $pdf)]);

        $content = $this->api($client)->fetch('123456789', '1234-5678-pdf-1234', DocumentFormat::PDF);

        $request = $client->lastRequest();
        self::assertSame(
            'https://www.mybring.com/document-search/api/v1/document/123456789/1234-5678-pdf-1234',
            (string) $request->getUri(),
        );
        self::assertSame('application/pdf', $request->getHeaderLine('Accept'));
        self::assertSame($pdf, $content->content);
        self::assertTrue($content->isPdf());
        self::assertFalse($content->isJson());
    }

    public function testFetchAcceptsAnyTypeByDefaultAndDecodesJson(): void
    {
        $client = new RecordingClient([
            new Response(200, ['Content-Type' => 'application/json;charset=UTF-8'], '{"declaration":{"number":"24NO1"}}'),
        ]);

        $content = $this->api($client)->fetch('123456789', '4321-8765-json-4321');

        self::assertSame('*/*', $client->lastRequest()->getHeaderLine('Accept'));
        self::assertTrue($content->isJson());
        self::assertSame(['declaration' => ['number' => '24NO1']], $content->toArray());
    }
}
