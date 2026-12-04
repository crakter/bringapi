<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/pickup/api/pickup-options
 *
 * @extends AbstractJsonEndpoint<PickupOptionsResponse>
 */
final class PickupOptionsEndpoint extends AbstractJsonEndpoint
{
    public function __construct(private readonly PickupOptionsRequest $request)
    {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/pickup/api/pickup-options';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return $this->request->toQuery();
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupOptionsResponse
    {
        return PickupOptionsResponse::fromArray($decoded);
    }
}
