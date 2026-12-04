<?php

declare(strict_types=1);

/*
 * Bring API v4 — Reports example: generate a report, poll its status,
 * download the file.
 *
 * Run from project root:
 *   php examples/v4_Reports.php PARCELS_NORWAY-00012341234 PARCELS_COMPLETE_STATUS
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Reports\ReportType;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\ReportFormat;
use Bring\Api\Exception\BringException;

$customerId = $argv[1] ?? 'PARCELS_NORWAY-00012341234';
$reportTypeId = $argv[2] ?? ReportType::PARCELS_COMPLETE_STATUS;

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
));
$reports = $bring->reports();

foreach (ReportType::replacementsFor($reportTypeId) as $replacement) {
    fprintf(STDERR, "Note: Bring is retiring %s; consider %s.\n", $reportTypeId, $replacement);
}

try {
    // The parameters each report type takes are listed by
    // $reports->listAvailableReportsForCustomer($customerId).
    $generated = $reports->generate($customerId, $reportTypeId, [
        'fromDate' => new DateTimeImmutable('-7 days'),
        'toDate' => new DateTimeImmutable('today'),
    ], Language::ENGLISH);
    $reportId = $generated->reportId ?? throw new RuntimeException('No report ID in the response.');

    // Bring limits each user to 20 reports in progress; poll politely.
    do {
        sleep(5);
        $status = $reports->status($reportId);
    } while ($status->isPending());

    if (!$status->isReady()) {
        fprintf(STDERR, "Report %s ended with status %s\n", $reportId, $status->status);
        exit(1);
    }

    $file = sprintf('%s.%s', $reportId, ReportFormat::XLSX->extension());
    file_put_contents($file, $reports->download($reportId, ReportFormat::XLSX));
    printf("Saved %s\n", $file);
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
