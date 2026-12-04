<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Endpoint\RequiresClientUrl;
use Bring\Api\Endpoint\SupportsTestMode;
use Bring\Api\Http\HeaderNames;
use Bring\Api\Http\HttpMethod;

/**
 * POST https://api.bring.com/booking/api/create
 *
 * The only booking operation Bring documents (base URL
 * https://api.bring.com/booking, path /api/create).
 *
 * @extends AbstractJsonEndpoint<BookingResponse>
 */
final class BookEndpoint extends AbstractJsonEndpoint implements SupportsTestMode, RequiresClientUrl
{
    public function __construct(private readonly BookingRequest $request)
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
        return 'https://api.bring.com/booking/api/create';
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
    protected function parseDecoded(array $decoded): BookingResponse
    {
        return BookingResponse::fromArray($decoded);
    }
}
