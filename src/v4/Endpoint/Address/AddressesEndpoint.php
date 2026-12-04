<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/addresses
 *
 * Addresses matching the query; `limit` defaults to 10, max 10.
 *
 * @extends AbstractJsonEndpoint<AddressListResponse>
 */
final class AddressesEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly AddressQuery $query,
        private readonly ?int $page = null,
        private readonly ?int $limit = null,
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
        return sprintf('https://api.bring.com/address/api/%s/addresses', strtolower($this->country->value));
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return array_filter(
            $this->query->toQuery() + ['page' => $this->page, 'limit' => $this->limit],
            static fn (mixed $v): bool => $v !== null,
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): AddressListResponse
    {
        return AddressListResponse::fromArray($decoded);
    }
}
