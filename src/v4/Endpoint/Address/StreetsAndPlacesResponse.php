<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

/** `StreetsAndPlaces`: the answer of GET /api/{country-code}/suggestions. */
final class StreetsAndPlacesResponse
{
    /**
     * @param list<StreetOrPlace> $streetsAndPlaces
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly array $streetsAndPlaces,
        public readonly ?Navigation $navigation,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        return new self(
            array_map(StreetOrPlace::fromArray(...), Field::objects($decoded, 'streets_and_places')),
            Navigation::from($decoded),
            $decoded,
        );
    }
}
