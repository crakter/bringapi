<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/tracking/api/v2/tracking.json?q={query}
 *
 * Bring documents the Tracking API under the base URL
 * `https://api.bring.com/tracking` with the path
 * `/api/{version}/tracking.{extension}`; v2 is the latest version.
 *
 * @extends AbstractJsonEndpoint<TrackingResponse>
 */
final class TrackEndpoint extends AbstractJsonEndpoint
{
    public function __construct(private readonly string $query)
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
        return 'https://api.bring.com/tracking/api/v2/tracking.json';
    }

    /** @return array<string, mixed> */
    #[\Override]
    protected function queryParameters(): array
    {
        return ['q' => $this->query];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): TrackingResponse
    {
        return TrackingResponse::fromArray($decoded);
    }
}
