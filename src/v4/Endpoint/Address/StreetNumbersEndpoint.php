<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Address;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Country;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/address/api/{country-code}/streets/{id}/numbers
 *
 * Available street numbers of a street; `limit` defaults to 20, max 100.
 *
 * @extends AbstractJsonEndpoint<StreetNumbersResponse>
 */
final class StreetNumbersEndpoint extends AbstractJsonEndpoint
{
    public function __construct(
        private readonly Country $country,
        private readonly string $streetId,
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
        return sprintf(
            'https://api.bring.com/address/api/%s/streets/%s/numbers',
            strtolower($this->country->value),
            rawurlencode($this->streetId),
        );
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return array_filter(
            ['page' => $this->page, 'limit' => $this->limit],
            static fn (?int $v): bool => $v !== null,
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): StreetNumbersResponse
    {
        return StreetNumbersResponse::fromArray($decoded);
    }
}
