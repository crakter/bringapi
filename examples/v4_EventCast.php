<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\EventCast\EventCastApi;
use Bring\Api\Endpoint\EventCast\TrackingWebhookRequest;
use Bring\Api\Endpoint\EventCast\WebhookConfiguration;
use Bring\Api\Endpoint\EventCast\WebhookHeader;
use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\BringException;

// Registers a webhook on one of Bring's test tracking numbers, asks Bring
// to send it a test callback, then deletes it again.
//
//   php examples/v4_EventCast.php https://example.com/bring/callback [TESTPACKAGEDELIVERED]
//
// Your callback controller reads Bring's requests with WebhookReceiver:
//
//   $receiver = new WebhookReceiver('x-webhook-secret', getenv('WEBHOOK_SECRET'));
//   $event = $receiver->receive($psr7ServerRequest); // throws WebhookVerificationException
//   $event->eventStatus(); // TrackingEventStatus::DELIVERED, …

$callbackUrl = $argv[1] ?? 'https://example.com/bring/callback';
$trackingId = $argv[2] ?? 'TESTPACKAGEDELIVERED';
$secret = getenv('WEBHOOK_SECRET') ?: bin2hex(random_bytes(16));

$bring = ApiClient::withCredentials(new Credentials(
    uid: getenv('BRING_UID') ?: 'me@example.com',
    apiKey: getenv('BRING_API_KEY') ?: 'demo-key',
    clientUrl: 'https://example.com',
));
$eventCast = new EventCastApi($bring->transport());

try {
    $webhook = $eventCast->registerTrackingWebhook(new TrackingWebhookRequest(
        $trackingId,
        new WebhookConfiguration($callbackUrl, [new WebhookHeader('x-webhook-secret', $secret)]),
        [TrackingEventStatus::IN_TRANSIT, TrackingEventStatus::READY_FOR_PICKUP, TrackingEventStatus::DELIVERED],
    ));
    printf("webhook %s on %s, expires %s\n", $webhook->id, $webhook->trackingId, $webhook->expiry?->format(DATE_ATOM) ?? '-');

    printf("test: %s\n", $eventCast->testWebhook($webhook->id));

    foreach ($eventCast->trackingWebhooks() as $w) {
        printf("  %s  %s  [%s]\n", $w->id, $w->trackingId, implode(', ', $w->eventGroups));
    }

    $eventCast->deleteTrackingWebhook($webhook->id);
    echo "deleted\n";
} catch (BringException $e) {
    fprintf(STDERR, "Bring error: %s\n", $e->getMessage());
    exit(1);
}
