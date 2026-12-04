<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Enum\Country;
use Bring\Api\Exception\InvalidArgumentException;

/**
 * Optional query parameters of the pickup point searches
 * (GET .../postalCode/{postalCode} and .../location/{latitude},{longitude}).
 *
 * Bring strongly recommends passing the recipient's street and street
 * number with a postal code search; otherwise the centre of the postal
 * code area is used.
 */
final class PickupPointSearchOptions
{
    /**
     * @param string|null       $openOnOrBefore     "HHmm": open on or before this time
     * @param string|null       $openOnOrAfter      "HHmm": open on or after this time
     * @param string|null       $searchForText      free text matched against name, address, city,
     *                                              municipality, county and location description
     * @param int|null          $numberOfResponses  how many pickup points to return (Bring's default: 10)
     * @param list<Capability>  $capabilities       only pickup points with these capabilities
     * @param Country|null      $requestCountryCode country of the requester; only applies to Norwegian pickup points
     */
    public function __construct(
        public readonly ?string $street = null,
        public readonly ?string $streetNumber = null,
        public readonly ?OpeningHoursSearchType $openingHoursSearchType = null,
        public readonly ?string $openOnOrBefore = null,
        public readonly ?string $openOnOrAfter = null,
        public readonly ?string $searchForText = null,
        public readonly ?PickupPointType $pickupPointType = null,
        public readonly ?int $numberOfResponses = null,
        public readonly array $capabilities = [],
        public readonly ?Country $requestCountryCode = null,
    ) {
        foreach (['openOnOrBefore' => $openOnOrBefore, 'openOnOrAfter' => $openOnOrAfter] as $name => $time) {
            if ($time !== null && preg_match('/^([01]\d|2[0-3])[0-5]\d$/', $time) !== 1) {
                throw new InvalidArgumentException(sprintf('PickupPointSearchOptions: %s must be HHmm (e.g. "0800"), got "%s".', $name, $time));
            }
        }
        if ($numberOfResponses !== null && $numberOfResponses < 1) {
            throw new InvalidArgumentException('PickupPointSearchOptions: numberOfResponses must be at least 1.');
        }
    }

    /**
     * Query parameters, as Bring names them. Capabilities are sent as
     * repeated `capabilities=` keys.
     *
     * @return array<string, string|int|list<string>>
     */
    public function toQuery(): array
    {
        $q = [
            'street' => $this->street,
            'streetNumber' => $this->streetNumber,
            'openingHoursSearchType' => $this->openingHoursSearchType?->value,
            'openOnOrBefore' => $this->openOnOrBefore,
            'openOnOrAfter' => $this->openOnOrAfter,
            'searchForText' => $this->searchForText,
            'pickupPointType' => $this->pickupPointType?->queryValue(),
            'requestCountryCode' => $this->requestCountryCode?->value,
            'numberOfResponses' => $this->numberOfResponses,
            'capabilities' => $this->capabilities === []
                ? null
                : array_map(static fn (Capability $c): string => $c->value, $this->capabilities),
        ];

        return array_filter($q, static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
