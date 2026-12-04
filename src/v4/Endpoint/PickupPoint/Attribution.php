<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\Address\Field;

/**
 * Credit to show next to the distances when the data behind them is
 * licensed that way, e.g. "© OpenStreetMap contributors".
 */
final class Attribution
{
    public function __construct(
        public readonly ?string $text,
        public readonly ?string $url,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(Field::string($a, 'text'), Field::string($a, 'url'));
    }
}
