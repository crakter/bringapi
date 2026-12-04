<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/addresses/{id}
 *
 * Unknown ids are answered with HTTP 404 (NOT_FOUND).
 *
 * @extends AbstractJsonEndpoint<AddressDetails>
 */
final class AddressByIdEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $addressId,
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
            'https://api.bring.com/address/api/%s/addresses/%s',
            strtolower($this->country->value),
            rawurlencode($this->addressId),
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): AddressDetails
    {
        return AddressDetails::fromArray($decoded);
    }
}
