<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Reports\DownloadEndpoint;
use Bring\Api\Endpoint\Reports\ReportStatusResponse;
use Bring\Api\Enum\ReportFormat;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DownloadEndpoint::class)]
#[CoversClass(ReportFormat::class)]
final class DownloadEndpointTest extends TestCase
{
    private const REPORT_ID = '4cb1f149-19b9-4403-a871-17e1d142214f';

    /** Abridged "Successful" example of "Get report" from Bring's docs. */
    private const XML_REPORT = '<Report xmlns="urn:bring.no/mybring/Report"><MetaData>'
        . '<ReportName>Delivered to recipient</ReportName><NumberOfRows>0</NumberOfRows>'
        . '</MetaData><Lines></Lines></Report>';

    private function client(string $body = self::XML_REPORT): RecordingClient
    {
        return new RecordingClient([new Response(200, ['Content-Type' => 'application/xml'], $body)]);
    }

    public function testDefaultsToXml(): void
    {
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $body = $api->reports()->download(self::REPORT_ID);

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.xml', (string) $request->getUri());
        self::assertSame('application/xml', $request->getHeaderLine('Accept'));
        self::assertSame(self::XML_REPORT, $body);
    }

    #[DataProvider('provideDocumentedFormats')]
    public function testDocumentedFormats(ReportFormat $format, string $suffix, string $accept): void
    {
        $client = $this->client('bytes');
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        self::assertSame('bytes', $api->reports()->download(self::REPORT_ID, $format));

        $request = $client->lastRequest();
        // Same URLs Bring hands out as xmlUrl / xlsUrl / csvUrl in the status response.
        self::assertSame('https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.' . $suffix, (string) $request->getUri());
        self::assertSame($accept, $request->getHeaderLine('Accept'));
    }

    /** @return iterable<string, array{ReportFormat, string, string}> */
    public static function provideDocumentedFormats(): iterable
    {
        yield 'xml' => [ReportFormat::XML, 'xml', 'application/xml'];
        yield 'excel' => [ReportFormat::XLSX, 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        yield 'csv (zip)' => [ReportFormat::CSV, 'csv', 'application/zip'];
        yield 'deprecated xls downloads xlsx' => [ReportFormat::XLS, 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    }

    public function testCompressAddsQueryParameterForXml(): void
    {
        $client = $this->client('PK');
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->download(self::REPORT_ID, ReportFormat::XML, compress: true);

        self::assertSame(
            'https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.xml?compress=true',
            (string) $client->lastRequest()->getUri(),
        );
    }

    public function testCompressIsRejectedForNonXmlFormats(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DownloadEndpoint(self::REPORT_ID, ReportFormat::XLSX, compress: true);
    }

    public function testStatusUrlForFormat(): void
    {
        $status = ReportStatusResponse::fromArray([
            'csvUrl' => 'https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.csv',
            'status' => 'DONE',
            'xlsUrl' => 'https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.xlsx',
            'xmlUrl' => 'https://www.mybring.com/reports/api/report/' . self::REPORT_ID . '.xml',
        ]);

        self::assertSame($status->xmlUrl, $status->urlFor(ReportFormat::XML));
        self::assertSame($status->xlsUrl, $status->urlFor(ReportFormat::XLSX));
        self::assertSame($status->csvUrl, $status->urlFor(ReportFormat::CSV));
    }
}
