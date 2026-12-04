<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Language;
use Bring\Api\Exception\BringApiException;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;
use Psr\Http\Message\ResponseInterface;

/**
 * GET https://api.bring.com/tracking/api/v2/tracking.json?q={query}[&lang=…][&extraInfo=true]
 *
 * Bring documents the Tracking API under the base URL
 * `https://api.bring.com/tracking` with the path
 * `/api/{version}/tracking.{extension}`; v2 is the latest version.
 *
 * Bring reports errors inside the `consignmentSet` envelope, as
 * `{"error": {"code": 404, "message": "No shipments found"}}` entries,
 * and documents those for HTTP 200 as well as for 400/404/429/500/503.
 * A non-2xx answer becomes a {@see BringApiException} in the transport.
 * A 2xx answer whose entries are *all* errors is raised the same way,
 * with the envelope's code as the status code, so "not found" or "too
 * many requests" look the same whichever HTTP status Bring picked. A
 * response that mixes consignments and errors is returned; see
 * {@see TrackingResponse::errors()}.
 *
 * @extends AbstractJsonEndpoint<TrackingResponse>
 */
final class TrackEndpoint extends AbstractJsonEndpoint
{
    /**
     * @param string        $query     tracking number, shipment number or reference (`q`)
     * @param Language|null $lang      response language (`lang`); Bring supports en, no, sv and da
     * @param bool          $extraInfo sends `extraInfo=true`; listed in Bring's OpenAPI
     *                                 document (default "false") without a description
     */
    public function __construct(
        private readonly string $query,
        private readonly ?Language $lang = null,
        private readonly bool $extraInfo = false,
    ) {
        if (trim($query) === '') {
            throw new InvalidArgumentException('TrackEndpoint: the query (q) must not be empty.');
        }
        if ($lang === Language::FINNISH) {
            throw new InvalidArgumentException(
                'TrackEndpoint: the Tracking API supports the languages en, no, sv and da, not fi.',
            );
        }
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
        $params = ['q' => $this->query];
        if ($this->lang !== null) {
            $params['lang'] = $this->lang->value;
        }
        if ($this->extraInfo) {
            $params['extraInfo'] = 'true';
        }

        return $params;
    }

    /**
     * @throws BringApiException when every entry of the 2xx response is an error
     */
    #[\Override]
    public function parseResponse(ResponseInterface $response): TrackingResponse
    {
        $result = parent::parseResponse($response);
        if (!$result->isErrorOnly()) {
            return $result;
        }

        $errors = $result->errors();
        $code = (int) ($errors[0] ?? null)?->code;

        throw new BringApiException(
            $code >= 400 && $code <= 599 ? $code : $response->getStatusCode(),
            $errors,
            $response,
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): TrackingResponse
    {
        return TrackingResponse::fromArray($decoded);
    }
}
