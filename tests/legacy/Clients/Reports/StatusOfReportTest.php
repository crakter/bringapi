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

use Crakter\BringApi\Clients\Reports\StatusOfReport;
use Crakter\BringApi\Exception\BringClientException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

/**
 * Fixtures are the "Report status done / failed / not done" response
 * examples of the Reports API "Check report status" endpoint.
 */
class StatusOfReportTest extends TestCase
{
    private const DONE = '{"csvUrl":"https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.csv",'
        . '"status":"DONE",'
        . '"xlsUrl":"https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xlsx",'
        . '"xmlUrl":"https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xml"}';

    private function reportStatus(string $json): StatusOfReport
    {
        return (new StatusOfReport())->setReturnJson()->setResponse(new Response(200, [], $json));
    }

    public function testDone(): void
    {
        $status = $this->reportStatus(self::DONE);

        $this->assertTrue($status->checkStatus());
        $this->assertFalse($status->isFailed());
        $this->assertSame('DONE', $status->getStatus());
        $this->assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xml', $status->getXmlUrl());
        $this->assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.xlsx', $status->getXlsUrl());
        $this->assertSame('https://www.mybring.com/reports/api/report/4cb1f149-19b9-4403-a871-17e1d142214f.csv', $status->getCsvUrl());
    }

    public function testResultReportIdHasNoExtension(): void
    {
        $this->assertSame('4cb1f149-19b9-4403-a871-17e1d142214f', $this->reportStatus(self::DONE)->getResultReportId());
    }

    public function testFailed(): void
    {
        $status = $this->reportStatus('{"status":"FAILED"}');

        $this->assertFalse($status->checkStatus());
        $this->assertTrue($status->isFailed());
        $this->assertSame('FAILED', $status->getXmlUrl());
        $this->assertSame('FAILED', $status->getXlsUrl());
        $this->assertSame('FAILED', $status->getCsvUrl());
    }

    public function testResultReportIdThrowsWhenFailed(): void
    {
        $this->expectException(BringClientException::class);
        $this->expectExceptionMessage('FAILED');
        $this->reportStatus('{"status":"FAILED"}')->getResultReportId();
    }

    public function testNotDone(): void
    {
        $status = $this->reportStatus('{"status":"NOT_DONE"}');

        $this->assertFalse($status->checkStatus());
        $this->assertFalse($status->isFailed());
        $this->assertSame('NOT_DONE', $status->getCsvUrl());
    }

    public function testResultReportIdThrowsWhenNotDone(): void
    {
        $this->expectException(BringClientException::class);
        $this->reportStatus('{"status":"NOT_DONE"}')->getResultReportId();
    }
}
