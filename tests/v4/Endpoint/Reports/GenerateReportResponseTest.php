<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\Endpoint\Reports\GenerateReportResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GenerateReportResponse::class)]
final class GenerateReportResponseTest extends TestCase
{
    #[DataProvider('provideStatusUrls')]
    public function testReportIdFromStatusUrl(string $statusUrl, ?string $expected): void
    {
        self::assertSame($expected, GenerateReportResponse::fromArray(['statusUrl' => $statusUrl])->reportId);
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function provideStatusUrls(): iterable
    {
        $id = 'db285042-6e8d-4563-94ca-eb1100706a73';
        yield 'documented, trailing slash' => ["https://www.mybring.com/reports/api/report/$id/status/", $id];
        yield 'no trailing slash' => ["https://www.mybring.com/reports/api/report/$id/status", $id];
        yield 'json suffix' => ["https://www.mybring.com/reports/api/report/$id/status.json", $id];
        yield 'xml suffix' => ["http://www.mybring.com/reports/api/report/$id/status.xml", $id];
        yield 'unrelated url' => ['https://www.mybring.com/reports/api/generate/', null];
        yield 'empty' => ['', null];
    }

    public function testMissingStatusUrlLeavesBothNull(): void
    {
        $response = GenerateReportResponse::fromArray([]);

        self::assertNull($response->statusUrl);
        self::assertNull($response->reportId);
    }
}
