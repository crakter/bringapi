<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\PickupPoint;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/pickuppoint/api/pickuppoint/{country}/postalCode/{postalCode}/default
 *
 * The default pickup point for a postal code. Bring supports this for
 * Norwegian postal codes only.
 *
 * @extends AbstractJsonEndpoint<PickupPointResponse>
 */
final class DefaultByPostalCodeEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $postalCode,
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
            'https://api.bring.com/pickuppoint/api/pickuppoint/%s/postalCode/%s/default',
            $this->country->value,
            rawurlencode($this->postalCode),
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
    protected function parseDecoded(array $decoded): PickupPointResponse
    {
        return PickupPointResponse::fromArray($decoded);
    }
}
