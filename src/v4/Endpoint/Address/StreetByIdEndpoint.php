<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/streets/{id}
 *
 * Unknown ids are answered with HTTP 404 (NOT_FOUND).
 *
 * @extends AbstractJsonEndpoint<StreetOrPlace>
 */
final class StreetByIdEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $streetId,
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
            'https://api.bring.com/address/api/%s/streets/%s',
            strtolower($this->country->value),
            rawurlencode($this->streetId),
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): StreetOrPlace
    {
        return StreetOrPlace::fromArray($decoded);
    }
}
