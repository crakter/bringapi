<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Enum\TrackingEventStatus;

final class TrackedEvent
{
    public function __construct(
        public readonly ?\DateTimeImmutable $dateIso,
        public readonly string $description,
        /** Bring's raw event status, e.g. "DELIVERED"; see {@see eventStatus()} for the enum. */
        public readonly ?string $status,
        public readonly ?string $city,
        public readonly ?string $countryCode,
        /**
         * Link to the delivery signature image, read from the event's
         * `recipientSignature.linkToImage`; null when the event carries
         * no signature. Bring sends it as a relative path, e.g.
         * `api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName`.
         * Pass it to {@see TrackingApi::signature()} for the image bytes,
         * or {@see TrackingApi::signatureUrl()} for a full URL.
         */
        public readonly ?string $signatureLink,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
        /**
         * Name the recipient signed with (`recipientSignature.name`);
         * null when Bring sends none or an empty one.
         */
        public readonly ?string $recipientSignatureName = null,
        /** Date for display as Bring formats it (`displayDate`), e.g. "30.09.2010". */
        public readonly ?string $displayDate = null,
        /** Time for display as Bring formats it (`displayTime`), e.g. "17.45". */
        public readonly ?string $displayTime = null,
        /** Bring flags minor events (`insignificant`) that tracking pages may hide. */
        public readonly bool $insignificant = false,
    ) {
    }

    /**
     * {@see $status} as an enum; statuses Bring adds later, and a missing
     * status, map to {@see TrackingEventStatus::UNKNOWN}.
     */
    public function eventStatus(): TrackingEventStatus
    {
        return TrackingEventStatus::fromApi($this->status);
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $iso = null;
        if (isset($a['dateIso']) && is_string($a['dateIso'])) {
            try {
                $iso = new \DateTimeImmutable($a['dateIso']);
            } catch (\Exception) {
                $iso = null;
            }
        }

        $signature = is_array($a['recipientSignature'] ?? null) ? $a['recipientSignature'] : [];

        return new self(
            dateIso: $iso,
            description: (string) ($a['description'] ?? ''),
            status: isset($a['status']) ? (string) $a['status'] : null,
            city: isset($a['city']) ? (string) $a['city'] : null,
            countryCode: isset($a['countryCode']) ? (string) $a['countryCode'] : null,
            signatureLink: self::nonEmpty($signature['linkToImage'] ?? null),
            raw: $a,
            recipientSignatureName: self::nonEmpty($signature['name'] ?? null),
            displayDate: self::nonEmpty($a['displayDate'] ?? null),
            displayTime: self::nonEmpty($a['displayTime'] ?? null),
            insignificant: ($a['insignificant'] ?? false) === true,
        );
    }

    private static function nonEmpty(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
