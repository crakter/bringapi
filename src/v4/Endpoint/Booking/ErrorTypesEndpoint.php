<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://api.bring.com/booking/api/errors
 *
 * @extends AbstractJsonEndpoint<ErrorTypesResponse>
 */
final class ErrorTypesEndpoint extends AbstractJsonEndpoint
{
    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/booking/api/errors';
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): ErrorTypesResponse
    {
        return ErrorTypesResponse::fromArray($decoded);
    }
}
