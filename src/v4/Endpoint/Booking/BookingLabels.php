<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * confirmation.labels of a booking response (DtoLabels): a link to the
 * label and/or the label itself, base64-encoded.
 */
final class BookingLabels
{
    public function __construct(
        public readonly ?string $link,
        public readonly ?string $base64,
    ) {
    }

    /** @param array<mixed, mixed>|null $a */
    public static function fromArray(?array $a): ?self
    {
        if ($a === null) {
            return null;
        }

        return new self(
            link: ResponseValue::string($a['link'] ?? null),
            base64: ResponseValue::string($a['base64'] ?? null),
        );
    }
}
