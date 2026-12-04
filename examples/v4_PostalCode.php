<?php

declare(strict_types=1);

/*
 * Bring API v4 — Postal-code lookup example
 *
 * Run from project root:
 *   php examples/v4_PostalCode.php 0150
 *   php examples/v4_PostalCode.php 0150 NO
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\BringException;

$postalCode = $argv[1] ?? '0150';
$country = Country::tryFrom($argv[2] ?? 'NO') ?? Country::NO;

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
));

try {
    // Postal Code API (preferred). A postal code can map to several cities.
    $modern = $bring->address()->postalCode($country, $postalCode);
    foreach ($modern->postalCodes as $pc) {
        printf(
            "postal code API → %s %s, municipality=%s, type=%s\n",
            $pc->postalCode,
            $pc->city,
            $pc->municipality ?? '-',
            $pc->postalCodeType ?? '-',
        );
    }

    // Legacy lookup (deprecated): city is null when the code is invalid.
    $legacy = $bring->postalCode()->lookup($postalCode, $country);
    printf("legacy lookup   → city=%s, valid=%s\n", $legacy->city ?? '-', $legacy->valid ? 'yes' : 'no');
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
