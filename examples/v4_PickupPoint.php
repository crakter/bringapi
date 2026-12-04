<?php

declare(strict_types=1);

/*
 * Bring API v4 — Pickup Point lookup example
 *
 * Run from project root:
 *   php examples/v4_PickupPoint.php 0150
 *   php examples/v4_PickupPoint.php 0150 "Dronningens gate" 30
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\PickupPoint\PickupPointSearchOptions;
use Bring\Api\Enum\Country;
use Bring\Api\Exception\BringException;

$postalCode = $argv[1] ?? '0150';
// Bring strongly recommends sending the recipient's street address too.
$options = new PickupPointSearchOptions(
    street: $argv[2] ?? null,
    streetNumber: $argv[3] ?? null,
    numberOfResponses: 5,
);

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
));

try {
    $points = $bring->pickupPoint()->byPostalCode(Country::NO, $postalCode, $options);
    foreach ($points->pickupPoints as $pp) {
        printf(
            "%-30s  %-6s  %s, %s %s  (%s km)\n",
            $pp->name,
            $pp->pickupPointType ?? '',
            $pp->address,
            $pp->postalCode,
            $pp->city,
            $pp->distanceInKm ?? '?',
        );
    }
    if ($points->attribution !== null) {
        printf("Distances: %s\n", $points->attribution->text ?? '');
    }
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
