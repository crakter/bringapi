<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Reports\GenerateReportEndpoint;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(GenerateReportEndpoint::class)]
final class GenerateReportEndpointTest extends TestCase
{
    /** The documented 202 response of "Generate a report". */
    private const ACCEPTED_BODY = '{"statusUrl":"https://www.mybring.com/reports/api/report/db285042-6e8d-4563-94ca-eb1100706a73/status/"}';

    private function client(): RecordingClient
    {
        return new RecordingClient([
            new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED_BODY),
        ]);
    }

    public function testReportIdIsTakenFromTheStatusUrl(): void
    {
        // Bring's 202 body only carries statusUrl; there is no reportId key.
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $response = $api->reports()->generate('PARCELS_NORWAY-00012341234', 'PARCELS-DELIVERED');

        self::assertSame('db285042-6e8d-4563-94ca-eb1100706a73', $response->reportId);
        self::assertSame(
            'https://www.mybring.com/reports/api/report/db285042-6e8d-4563-94ca-eb1100706a73/status/',
            $response->statusUrl,
        );
    }

    public function testUsesGetNotPost(): void
    {
        // Regression: Bring's /reports/api/generate route only accepts GET.
        // A POST is rejected with 405 Method Not Allowed (empty body).
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->generate('PARCELS_NORWAY-00012341234', 'MASTER-SPECIFIED_INVOICE');

        self::assertSame('GET', $client->lastRequest()->getMethod());
    }

    public function testHardcodesJsonUrl(): void
    {
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->generate('PARCELS_NORWAY-00012341234', 'MASTER-SPECIFIED_INVOICE');

        self::assertStringStartsWith(
            'https://www.mybring.com/reports/api/generate/PARCELS_NORWAY-00012341234/MASTER-SPECIFIED_INVOICE.json',
            (string) $client->lastRequest()->getUri(),
        );
    }

    public function testParametersGoIntoQueryStringNotBody(): void
    {
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->generate(
            'PARCELS_NORWAY-00012341234',
            'MASTER-SPECIFIED_INVOICE',
            ['invoiceNumber' => '12345'],
        );

        $request = $client->lastRequest();
        self::assertStringContainsString('invoiceNumber=12345', (string) $request->getUri());
        // A GET carries no JSON body — the params must not leak into one.
        self::assertSame('', (string) $request->getBody());
    }

    public function testBooleanParametersSerializeAsTrueFalseNotOneZero(): void
    {
        // PHP's http_build_query would emit 1/0; Bring expects literal true/false.
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->generate(
            'PARCELS_NORWAY-00012341234',
            'MASTER-SPECIFIED_INVOICE',
            ['includeSpecification' => true, 'onlyProcessed' => false],
        );

        $uri = (string) $client->lastRequest()->getUri();
        self::assertStringContainsString('includeSpecification=true', $uri);
        self::assertStringContainsString('onlyProcessed=false', $uri);
        self::assertStringNotContainsString('includeSpecification=1', $uri);
        self::assertStringNotContainsString('onlyProcessed=0', $uri);
    }

    public function testDateParametersAreFormattedAsDdMmYyyy(): void
    {
        // Bring documents date report parameters as "Format: DD.MM.YYYY".
        // Regression: http_build_query silently dropped DateTime objects, so
        // fromDate/toDate never reached Bring.
        $client = $this->client();
        $api = ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client);

        $api->reports()->generate(
            'PARCELS_NORWAY-00012341234',
            'PARCELS-PRE_NOTIFICATION_RECEIVED',
            [
                'fromDate' => new \DateTimeImmutable('2026-01-15'),
                'toDate' => new \DateTime('2026-02-03'),
            ],
        );

        $uri = (string) $client->lastRequest()->getUri();
        self::assertStringContainsString('fromDate=15.01.2026', $uri);
        self::assertStringContainsString('toDate=03.02.2026', $uri);
    }
}
