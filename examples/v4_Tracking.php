<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Enum\Language;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\BringException;

// Bring's documented test tracking numbers: TESTPACKAGEATPICKUPPOINT,
// TESTPACKAGEDELIVERED, TESTPACKAGEEDI, TESTPACKAGELOADEDFORDELIVERY.
$query = $argv[1] ?? 'TESTPACKAGEATPICKUPPOINT';

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
));

try {
    $resp = $bring->tracking()->track($query, Language::ENGLISH);
    foreach ($resp->consignments as $c) {
        if ($c->error !== null) {
            printf("error %s: %s\n", $c->error->code, $c->error->message);
            continue;
        }
        printf("consignment %s\n", $c->consignmentId);
        foreach ($c->packages as $pkg) {
            printf("  package %s — %s\n", $pkg->packageNumber, $pkg->statusDescription ?? '-');
            foreach ($pkg->events as $event) {
                printf(
                    "    %s  %-22s %s (%s)\n",
                    $event->dateIso?->format(DATE_ATOM) ?? '-',
                    $event->eventStatus()->value,
                    $event->description,
                    $event->city ?? '-',
                );
                if ($event->signatureLink !== null) {
                    printf("      signed by %s: %s\n", $event->recipientSignatureName ?? '-', $bring->tracking()->signatureUrl($event->signatureLink));
                }
            }
        }
    }
} catch (BringApiException $e) {
    // Includes "No shipments found" (404), whether Bring answers it with HTTP 200 or 404.
    fprintf(STDERR, "Bring error %d: %s\n", $e->getStatusCode(), $e->getMessage());
    exit(1);
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
