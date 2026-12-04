<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\Transport;

/**
 * Pickup Point API — https://developer.bring.com/api/pickup-point/.
 *
 * Bring only serves Norway, Sweden, Denmark and Finland for this endpoint.
 * Rate-limited to 80 req/s.
 */
final class PickupPointApi
{
    private const SUPPORTED = [Country::NO, Country::SE, Country::DK, Country::FI];

    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Every pickup point in a country.
     *
     * @param Country|null $requestCountryCode country of the requester; only applies to Norwegian pickup points
     */
    public function all(Country $country, ?Country $requestCountryCode = null): PickupPointListResponse
    {
        $this->assertSupported($country);

        return $this->transport->send(new ListByCountryEndpoint($country, $requestCountryCode));
    }

    /** @param Country|null $requestCountryCode country of the requester; only applies to Norwegian pickup points */
    public function byId(Country $country, string $pickupPointId, ?Country $requestCountryCode = null): PickupPointResponse
    {
        $this->assertSupported($country);

        return $this->transport->send(new ByIdEndpoint($country, $pickupPointId, $requestCountryCode));
    }

    /**
     * The pickup points closest to a postal code, sorted by driving time.
     * Pass the recipient's street and street number in $options for
     * accurate results.
     */
    public function byPostalCode(Country $country, string $postalCode, ?PickupPointSearchOptions $options = null): PickupPointListResponse
    {
        $this->assertSupported($country);

        return $this->transport->send(new ByPostalCodeEndpoint($country, $postalCode, $options));
    }

    public function byLocation(Country $country, float $latitude, float $longitude, ?PickupPointSearchOptions $options = null): PickupPointListResponse
    {
        $this->assertSupported($country);

        return $this->transport->send(new ByLocationEndpoint($country, $latitude, $longitude, $options));
    }

    /**
     * The default pickup point for a postal code. Bring supports this for
     * Norwegian postal codes only; other countries get a 400 from Bring.
     *
     * @param Country|null $requestCountryCode country of the requester (Bring accepts NO)
     */
    public function defaultByPostalCode(Country $country, string $postalCode, ?Country $requestCountryCode = null): PickupPointResponse
    {
        $this->assertSupported($country);

        return $this->transport->send(new DefaultByPostalCodeEndpoint($country, $postalCode, $requestCountryCode));
    }

    private function assertSupported(Country $country): void
    {
        if (!in_array($country, self::SUPPORTED, true)) {
            throw new InvalidArgumentException(sprintf(
                'PickupPointApi: country %s is not supported. Bring serves only %s.',
                $country->value,
                implode(', ', array_map(static fn (Country $c): string => $c->value, self::SUPPORTED)),
            ));
        }
    }
}
