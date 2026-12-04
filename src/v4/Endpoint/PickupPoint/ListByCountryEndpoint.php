<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/pickuppoint/api/pickuppoint/{country}/all
 *
 * @extends AbstractJsonEndpoint<PickupPointListResponse>
 */
final class ListByCountryEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly ?Country $requestCountryCode = null,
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
            'https://api.bring.com/pickuppoint/api/pickuppoint/%s/all',
            $this->country->value,
        );
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return $this->requestCountryCode === null ? [] : ['requestCountryCode' => $this->requestCountryCode->value];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupPointListResponse
    {
        return PickupPointListResponse::fromArray($decoded);
    }
}
