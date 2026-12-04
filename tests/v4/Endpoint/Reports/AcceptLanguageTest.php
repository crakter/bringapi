<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Reports\DownloadEndpoint;
use Bring\Api\Endpoint\Reports\GenerateReportEndpoint;
use Bring\Api\Endpoint\Reports\ReportsApi;
use Bring\Api\Endpoint\Reports\StatusEndpoint;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\ReportFormat;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Bring documents an optional Accept-Language header (en / no) on
 * "Generate a report", "Check the status of a report" and "Get report".
 */
#[CoversClass(GenerateReportEndpoint::class)]
#[CoversClass(StatusEndpoint::class)]
#[CoversClass(DownloadEndpoint::class)]
#[CoversClass(ReportsApi::class)]
final class AcceptLanguageTest extends TestCase
{
    private RecordingClient $client;

    private ReportsApi $reports;

    protected function setUp(): void
    {
        $this->client = new RecordingClient([
            new Response(202, [], '{"statusUrl":"https://www.mybring.com/reports/api/report/abc/status/"}'),
            new Response(200, [], '{"status":"NOT_DONE"}'),
            new Response(200, [], '<Report/>'),
        ]);
        $this->reports = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $this->client)->reports();
    }

    public function testLanguageIsSentWhenGiven(): void
    {
        $this->reports->generate('PARCELS_NORWAY-00012341234', 'PARCELS_COMPLETE_STATUS', [], Language::ENGLISH);
        $this->reports->status('abc', Language::NORWEGIAN_BOKMAL);
        $this->reports->download('abc', ReportFormat::XML, language: Language::ENGLISH);

        self::assertSame('en', $this->client->requests[0]->getHeaderLine('Accept-Language'));
        self::assertSame('no', $this->client->requests[1]->getHeaderLine('Accept-Language'));
        self::assertSame('en', $this->client->requests[2]->getHeaderLine('Accept-Language'));
    }

    public function testNoLanguageHeaderByDefault(): void
    {
        $this->reports->generate('PARCELS_NORWAY-00012341234', 'PARCELS_COMPLETE_STATUS');
        $this->reports->status('abc');
        $this->reports->download('abc');

        foreach ($this->client->requests as $request) {
            self::assertFalse($request->hasHeader('Accept-Language'));
        }
    }
}
