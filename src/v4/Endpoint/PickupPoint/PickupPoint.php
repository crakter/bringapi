<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\Address\Field;

/**
 * Single pickup point entry (`PickupPointDto`,
 * https://developer.bring.com/api/pickup-point/).
 *
 * Fields not mapped here are available in {@see $raw}.
 */
final class PickupPoint
{
    /**
     * @param array<mixed, mixed> $raw
     * @param list<string>        $capabilities see {@see Capability}
     * @param list<OpeningHour>   $openingHours regular weekly opening hours
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        /** Visiting address when Bring gives one, otherwise `address`. */
        public readonly ?string $address,
        /** Visiting postal code when Bring gives one, otherwise `postalCode`. */
        public readonly ?string $postalCode,
        /** Visiting city when Bring gives one, otherwise `city`. */
        public readonly ?string $city,
        public readonly ?string $countryCode,
        public readonly ?float $latitude,
        public readonly ?float $longitude,
        /**
         * @deprecated Not a field of Bring's PickupPointDto, so always null
         *             for real responses. Use {@see $openingHours} or
         *             {@see openingHoursOn()}.
         */
        public readonly ?string $openingHoursToday,
        public readonly array $raw,
        public readonly ?string $unitId = null,
        public readonly ?string $visitingAddress = null,
        public readonly ?string $visitingPostalCode = null,
        public readonly ?string $visitingCity = null,
        public readonly ?string $municipality = null,
        public readonly ?string $county = null,
        public readonly ?string $locationDescription = null,
        public readonly ?string $locationDescriptionEnglish = null,
        /** Human-readable summary, e.g. "Man - Søn: 0000-2359". */
        public readonly ?string $openingHoursNorwegian = null,
        /** Human-readable summary, e.g. "Mon - Sun: 0000-2359". */
        public readonly ?string $openingHoursEnglish = null,
        /** Bring's numeric/country-specific pickup point type code, e.g. "37" (Pakkeboks). */
        public readonly ?string $type = null,
        /** MANNED or LOCKER; see {@see pickupPointType()}. */
        public readonly ?string $pickupPointType = null,
        /** ACTIVE, INACTIVE or TEMPORARILY_DISABLED. */
        public readonly ?string $status = null,
        /** Null when Bring sends no distance (it sends "" for id lookups). */
        public readonly ?float $distanceInKm = null,
        /** AERIAL_DISTANCE or DRIVING_DISTANCE. */
        public readonly ?string $distanceType = null,
        public readonly ?int $durationInMinutes = null,
        public readonly ?MaxParcelDimensions $maxParcelDimensions = null,
        public readonly array $capabilities = [],
        public readonly array $openingHours = [],
        public readonly ?string $additionalServiceCode = null,
        public readonly ?string $postenMapsLink = null,
        public readonly ?string $googleMapsLink = null,
        public readonly ?string $routeMapsLink = null,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        // Bring sends latitude/longitude at the top level and again,
        // rounded, in "coordinate".
        $coordinate = Field::object($a, 'coordinate') ?? [];
        $dimensions = Field::object($a, 'maxParcelDimensions');
        $capabilities = Field::strings($a, 'capabilities');
        if ($capabilities === [] && Field::string($a, 'capabilities') !== null) {
            // The schema types the field as a string; the examples send a list.
            $capabilities = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) Field::string($a, 'capabilities')),
            ), static fn (string $c): bool => $c !== ''));
        }
        $visitingAddress = Field::string($a, 'visitingAddress');
        $visitingPostalCode = Field::string($a, 'visitingPostalCode');
        $visitingCity = Field::string($a, 'visitingCity');

        return new self(
            id: Field::string($a, 'id') ?? '',
            name: Field::string($a, 'name') ?? '',
            address: $visitingAddress ?? Field::string($a, 'address'),
            postalCode: $visitingPostalCode ?? Field::string($a, 'postalCode'),
            city: $visitingCity ?? Field::string($a, 'city'),
            countryCode: Field::string($a, 'countryCode'),
            latitude: Field::float($a, 'latitude') ?? Field::float($coordinate, 'latitude'),
            longitude: Field::float($a, 'longitude') ?? Field::float($coordinate, 'longitude'),
            openingHoursToday: Field::string($a, 'openingHoursToday'),
            raw: $a,
            unitId: Field::string($a, 'unitId'),
            visitingAddress: $visitingAddress,
            visitingPostalCode: $visitingPostalCode,
            visitingCity: $visitingCity,
            municipality: Field::string($a, 'municipality'),
            county: Field::string($a, 'county'),
            locationDescription: Field::string($a, 'locationDescription'),
            locationDescriptionEnglish: Field::string($a, 'locationDescriptionEnglish'),
            openingHoursNorwegian: Field::string($a, 'openingHoursNorwegian'),
            openingHoursEnglish: Field::string($a, 'openingHoursEnglish'),
            type: Field::string($a, 'type'),
            pickupPointType: Field::string($a, 'pickupPointType'),
            status: Field::string($a, 'status'),
            distanceInKm: Field::float($a, 'distanceInKm'),
            distanceType: Field::string($a, 'distanceType'),
            durationInMinutes: Field::int($a, 'durationInMinutes'),
            maxParcelDimensions: $dimensions === null ? null : MaxParcelDimensions::fromArray($dimensions),
            capabilities: $capabilities,
            openingHours: array_map(OpeningHour::fromArray(...), Field::objects($a, 'openingHours')),
            additionalServiceCode: Field::string($a, 'additionalServiceCode'),
            postenMapsLink: Field::string($a, 'postenMapsLink'),
            googleMapsLink: Field::string($a, 'googleMapsLink'),
            routeMapsLink: Field::string($a, 'routeMapsLink'),
        );
    }

    /** {@see $pickupPointType} as an enum; null when absent or unknown. */
    public function pickupPointType(): ?PickupPointType
    {
        return $this->pickupPointType === null ? null : PickupPointType::tryFrom(strtoupper($this->pickupPointType));
    }

    public function isLocker(): bool
    {
        return $this->pickupPointType() === PickupPointType::LOCKER;
    }

    public function hasCapability(Capability $capability): bool
    {
        return \in_array($capability->value, $this->capabilities, true);
    }

    /**
     * Regular opening hours for a weekday, or null when the pickup point
     * is closed that day (no entry).
     *
     * @param string|\DateTimeInterface $day "MONDAY" … "SUNDAY" (any case) or a date
     */
    public function openingHoursOn(string|\DateTimeInterface $day): ?OpeningHour
    {
        $wanted = strtoupper($day instanceof \DateTimeInterface ? $day->format('l') : $day);
        foreach ($this->openingHours as $hours) {
            if (strtoupper($hours->day) === $wanted) {
                return $hours;
            }
        }

        return null;
    }
}
