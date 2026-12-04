<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Endpoint\RequiresClientUrl;
use Bring\Api\Endpoint\SupportsTestMode;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/pickup/api/create
 *
 * Bring no longer documents the old /booking/api/pickupOrder; this endpoint
 * now sends the legacy {@see PickupRequest} to the Pickup API.
 *
 * @deprecated since 4.x, use {@see \Bring\Api\Endpoint\Pickup\CreatePickupEndpoint}
 *
 * @extends AbstractJsonEndpoint<PickupResponse>
 */
final class PickupEndpoint extends AbstractJsonEndpoint implements SupportsTestMode, RequiresClientUrl
{
    public function __construct(private readonly PickupRequest $request)
    {
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::POST;
    }

    #[\Override]
    protected function baseUri(): string
    {
        return 'https://api.bring.com/pickup/api/create';
    }

    /** @return array<mixed, mixed>|null */
    #[\Override]
    protected function jsonBody(): ?array
    {
        return $this->request->toArray();
    }

    /** @return array<string, string> */
    #[\Override]
    protected function extraHeaders(): array
    {
        return $this->request->testIndicator ? [HeaderNames::TEST_MODE => 'true'] : [];
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): PickupResponse
    {
        return PickupResponse::fromArray($decoded);
    }
}
