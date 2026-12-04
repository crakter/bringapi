<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/addresses/suggestions?q={query}
 *
 * Prefix search over street addresses (with house number and letter),
 * places and PO boxes (query prefixed by e.g. "postboks"), for a single
 * address input field. `limit` defaults to 10, max 10.
 *
 * @extends AbstractJsonEndpoint<AddressListResponse>
 */
final class AddressSuggestionsEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $query,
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
        return sprintf('https://api.bring.com/address/api/%s/addresses/suggestions', strtolower($this->country->value));
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return array_filter(
            ['q' => $this->query, 'page' => $this->page, 'limit' => $this->limit],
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
