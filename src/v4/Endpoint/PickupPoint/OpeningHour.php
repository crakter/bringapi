<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\Address\Field;

/** One `OpeningHourDto`: a weekday with opening and closing time ("HHmm", e.g. "0900"). */
final class OpeningHour
{
    public function __construct(
        /** MONDAY … SUNDAY */
        public readonly string $day,
        public readonly ?string $opening,
        public readonly ?string $closing,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            day: Field::string($a, 'day') ?? '',
            opening: Field::string($a, 'opening'),
            closing: Field::string($a, 'closing'),
        );
    }
}
