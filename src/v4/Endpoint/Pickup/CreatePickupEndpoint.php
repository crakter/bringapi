<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Pickup;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Endpoint\RequiresClientUrl;
use Bring\Api\Endpoint\SupportsTestMode;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/pickup/api/create
 *
 * The only Pickup API operation that documents X-Bring-Test-Indicator.
 *
 * @extends AbstractJsonEndpoint<PickupOrderResponse>
 */
final class CreatePickupEndpoint extends AbstractJsonEndpoint implements SupportsTestMode, RequiresClientUrl
{
    public function __construct(private readonly PickupOrderRequest $request)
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
    protected function parseDecoded(array $decoded): PickupOrderResponse
    {
        return PickupOrderResponse::fromArray($decoded);
    }
}
