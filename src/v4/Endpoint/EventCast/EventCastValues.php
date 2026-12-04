<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Enum\TrackingEventStatus;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Value conversions shared by the Event Cast DTOs.
 *
 * @internal
 */
final class EventCastValues
{
    private function __construct()
    {
    }

    /**
     * Normalises the events to subscribe to (`event_groups` / `eventSet`).
     * Bring takes the Tracking API event statuses and rejects wildcards.
     *
     * @param list<TrackingEventStatus|string> $events
     * @return list<string>
     */
    public static function eventNames(array $events, string $context): array
    {
        if ($events === []) {
            throw new InvalidArgumentException(sprintf('%s: subscribe to at least one event.', $context));
        }
        $names = [];
        foreach ($events as $event) {
            $name = $event instanceof TrackingEventStatus ? $event->value : strtoupper(trim($event));
            if ($name === '' || $name === '*' || $name === 'ALL' || $name === TrackingEventStatus::UNKNOWN->value) {
                throw new InvalidArgumentException(sprintf(
                    '%s: "%s" is not an event Bring can subscribe to; wildcards like * and ALL are not supported.',
                    $context,
                    $name,
                ));
            }
            $names[] = $name;
        }

        return array_values(array_unique($names));
    }

    /** A webhook subscription id, checked and encoded for use in a URL path. */
    public static function pathSegment(string $id): string
    {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Event Cast: webhookSubscriptionId must not be empty.');
        }

        return rawurlencode($id);
    }

    /** @return list<string> */
    public static function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    public static function string(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * Bring sends `2022-11-23T07:40:31+0000` on tracking webhooks and
     * callbacks, and `2024-05-22T07:42:13.86645` without an offset on
     * customer webhooks; the latter is read as UTC, the zone Bring
     * documents for callbacks.
     */
    public static function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
        } catch (\Exception) {
            return null;
        }
    }
}
