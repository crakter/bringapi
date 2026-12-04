<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Reports;

use Bring\Api\Endpoint\Reports\ReportStatusResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReportStatusResponse::class)]
final class ReportStatusResponseTest extends TestCase
{
    public function testDoneReportIsReady(): void
    {
        // Bring's real "finished" status is DONE (see the legacy
        // StatusOfReport::checkStatus() written against the live API).
        $response = ReportStatusResponse::fromArray(['status' => 'DONE']);

        self::assertTrue($response->isReady());
    }

    public function testNotDoneReportIsNotReady(): void
    {
        // NOT_DONE is what Bring returns while the report is still generating.
        $response = ReportStatusResponse::fromArray(['status' => 'NOT_DONE']);

        self::assertFalse($response->isReady());
    }

    /**
     * Regression: the previous implementation only recognised COMPLETED / READY —
     * values Bring never returns — so every polled report looked perpetually
     * unfinished and pending-report tables filled with rows that were never
     * collected.
     */
    #[DataProvider('provideStatusesThatBringNeverReadiesOn')]
    public function testStatusesBringNeverReturnsAreNotReady(string $status): void
    {
        self::assertFalse(ReportStatusResponse::fromArray(['status' => $status])->isReady());
    }

    /** @return iterable<string, array{string}> */
    public static function provideStatusesThatBringNeverReadiesOn(): iterable
    {
        yield 'completed (never emitted by Bring)' => ['COMPLETED'];
        yield 'ready (never emitted by Bring)' => ['READY'];
        yield 'empty' => [''];
    }

    public function testIsReadyIsCaseInsensitive(): void
    {
        self::assertTrue(ReportStatusResponse::fromArray(['status' => 'done'])->isReady());
    }

    public function testMissingStatusIsNotReady(): void
    {
        $response = ReportStatusResponse::fromArray([]);

        self::assertSame('', $response->status);
        self::assertFalse($response->isReady());
    }

    public function testDocumentedDoneResponseExposesAllThreeUrls(): void
    {
        // "Report status done" example from Bring's Reports API docs.
        $response = ReportStatusResponse::fromArray([
            'csvUrl' => 'https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.csv',
            'status' => 'DONE',
            'xlsUrl' => 'https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xlsx',
            'xmlUrl' => 'https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xml',
        ]);

        self::assertTrue($response->isReady());
        self::assertFalse($response->isFailed());
        self::assertFalse($response->isPending());
        self::assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.csv', $response->csvUrl);
        self::assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xlsx', $response->xlsUrl);
        self::assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xml', $response->xmlUrl);
    }

    public function testDocumentedFailedResponse(): void
    {
        $response = ReportStatusResponse::fromArray(['status' => 'FAILED']);

        self::assertTrue($response->isFailed());
        self::assertFalse($response->isReady());
        self::assertFalse($response->isPending());
        self::assertNull($response->xmlUrl);
        self::assertNull($response->xlsUrl);
        self::assertNull($response->csvUrl);
    }

    public function testDocumentedNotDoneResponseIsPending(): void
    {
        $response = ReportStatusResponse::fromArray(['status' => 'NOT_DONE']);

        self::assertTrue($response->isPending());
        self::assertFalse($response->isFailed());
    }

    public function testDeprecatedDownloadUrlFallsBackToXmlUrl(): void
    {
        // Bring has no downloadUrl field; the deprecated property keeps
        // pointing at the XML report for backward compatibility.
        $response = ReportStatusResponse::fromArray([
            'status' => 'DONE',
            'xmlUrl' => 'https://www.mybring.com/reports/api/report/abc.xml',
            'xlsUrl' => 'https://www.mybring.com/reports/api/report/abc.xlsx',
        ]);

        self::assertSame('https://www.mybring.com/reports/api/report/abc.xml', $response->downloadUrl);
    }

    public function testExplicitDownloadUrlWins(): void
    {
        $response = ReportStatusResponse::fromArray([
            'status' => 'DONE',
            'downloadUrl' => 'https://example.test/explicit',
            'xmlUrl' => 'https://www.mybring.com/reports/api/report/abc.xml',
        ]);

        self::assertSame('https://example.test/explicit', $response->downloadUrl);
    }

    public function testDownloadUrlNullWhenAbsent(): void
    {
        $response = ReportStatusResponse::fromArray(['status' => 'NOT_DONE']);

        self::assertNull($response->downloadUrl);
    }
}
