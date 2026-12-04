<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Body of POST /event-cast/api/v1/webhooks — a webhook on one shipment or
 * package number (not a reference or label-free code).
 *
 * Bring keeps the webhook for up to 30 days, or until the shipment is
 * delivered, and answers 409 when the same tracking id, events and
 * configuration are registered twice.
 */
final class TrackingWebhookRequest
{
    /** Bring's documented maximum length of `authenticator`. */
    public const MAX_AUTHENTICATOR_LENGTH = 40;

    /** @var list<string> */
    public readonly array $eventGroups;

    /**
     * @param list<TrackingEventStatus|string> $eventGroups   events to be notified about (`event_groups`)
     * @param string|null                      $authenticator optional value Bring stores with the webhook
     *                                                        (max 40 characters)
     */
    public function __construct(
        public readonly string $trackingId,
        public readonly WebhookConfiguration $configuration,
        array $eventGroups,
        public readonly ?string $authenticator = null,
    ) {
        if (trim($trackingId) === '') {
            throw new InvalidArgumentException('TrackingWebhookRequest: trackingId must not be empty.');
        }
        $configuration->assertValidForRegistration();
        self::assertAuthenticator($authenticator, 'TrackingWebhookRequest');
        $this->eventGroups = EventCastValues::eventNames($eventGroups, 'TrackingWebhookRequest');
    }

    /**
     * @return array{trackingId: string, configuration: array<string, mixed>, event_groups: list<string>, authenticator?: string}
     */
    public function toArray(): array
    {
        $a = [
            'trackingId' => $this->trackingId,
            'configuration' => $this->configuration->toTrackingArray(),
            'event_groups' => $this->eventGroups,
        ];
        if ($this->authenticator !== null) {
            $a['authenticator'] = $this->authenticator;
        }

        return $a;
    }

    /** @internal */
    public static function assertAuthenticator(?string $authenticator, string $context): void
    {
        if ($authenticator !== null && strlen($authenticator) > self::MAX_AUTHENTICATOR_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                '%s: authenticator must be at most %d characters.',
                $context,
                self::MAX_AUTHENTICATOR_LENGTH,
            ));
        }
    }
}
