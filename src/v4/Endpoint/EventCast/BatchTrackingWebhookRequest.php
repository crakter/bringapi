<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /event-cast/batch/api/v1/webhooks — the same webhook on up
 * to {@see MAX_TRACKING_IDS} shipment or package numbers at once.
 */
final class BatchTrackingWebhookRequest
{
    /** Bring creates at most 100 shipments per batch request. */
    public const MAX_TRACKING_IDS = 100;

    /** @var list<string> */
    public readonly array $trackingIds;

    /** @var list<string> */
    public readonly array $eventGroups;

    /**
     * @param list<string>                     $trackingIds   1 to 100 shipment or package numbers
     * @param list<TrackingEventStatus|string> $eventGroups   events to be notified about (`event_groups`)
     * @param string|null                      $authenticator optional value Bring stores with the webhooks
     */
    public function __construct(
        array $trackingIds,
        public readonly WebhookConfiguration $configuration,
        array $eventGroups,
        public readonly ?string $authenticator = null,
    ) {
        $ids = [];
        foreach ($trackingIds as $id) {
            if (trim($id) === '') {
                throw new InvalidArgumentException('BatchTrackingWebhookRequest: trackingIds must not contain empty values.');
            }
            $ids[] = $id;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            throw new InvalidArgumentException('BatchTrackingWebhookRequest: give at least one tracking id.');
        }
        if (count($ids) > self::MAX_TRACKING_IDS) {
            throw new InvalidArgumentException(sprintf(
                'BatchTrackingWebhookRequest: Bring accepts at most %d tracking ids per request, got %d.',
                self::MAX_TRACKING_IDS,
                count($ids),
            ));
        }
        $configuration->assertValidForRegistration();
        TrackingWebhookRequest::assertAuthenticator($authenticator, 'BatchTrackingWebhookRequest');

        $this->trackingIds = $ids;
        $this->eventGroups = EventCastValues::eventNames($eventGroups, 'BatchTrackingWebhookRequest');
    }

    /**
     * @return array{trackingIds: list<string>, configuration: array<string, mixed>, event_groups: list<string>, authenticator?: string}
     */
    public function toArray(): array
    {
        $a = [
            'trackingIds' => $this->trackingIds,
            'configuration' => $this->configuration->toTrackingArray(),
            'event_groups' => $this->eventGroups,
        ];
        if ($this->authenticator !== null) {
            $a['authenticator'] = $this->authenticator;
        }

        return $a;
    }
}
