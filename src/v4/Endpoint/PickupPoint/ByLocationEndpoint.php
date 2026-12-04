<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/pickuppoint/api/pickuppoint/{country}/location/{lat},{lng}
 *
 * @extends AbstractJsonEndpoint<PickupPointListResponse>
 */
final class ByLocationEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly float $latitude,
        private readonly float $longitude,
        private readonly ?PickupPointSearchOptions $options = null,
    ) {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return sprintf(
            'https://api.bring.com/pickuppoint/api/pickuppoint/%s/location/%s,%s',
            $this->country->value,
            rtrim(rtrim(sprintf('%.6F', $this->latitude), '0'), '.'),
            rtrim(rtrim(sprintf('%.6F', $this->longitude), '0'), '.'),
        );
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return $this->options?->toQuery() ?? [];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupPointListResponse
    {
        return PickupPointListResponse::fromArray($decoded);
    }
}
