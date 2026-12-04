<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/validation
 *
 * Validates either a structured {@see AddressQuery} (address_type and
 * postal_code are then mandatory) or a one-line address such as
 * "storgata 5, 1723 Sarpsborg" (`address`; the other parameters are then
 * redundant, so none are sent).
 *
 * @extends AbstractJsonEndpoint<AddressValidationResult>
 */
final class AddressValidationEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly AddressQuery|string $address,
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
        return sprintf('https://api.bring.com/address/api/%s/validation', strtolower($this->country->value));
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return \is_string($this->address) ? ['address' => $this->address] : $this->address->toQuery();
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): AddressValidationResult
    {
        return AddressValidationResult::fromArray($decoded);
    }
}
