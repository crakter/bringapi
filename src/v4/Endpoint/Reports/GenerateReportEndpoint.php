<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Enum\Language;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/reports/api/generate/{customerNumber}/{reportTypeId}.json
 *
 * Bring's report-generation route is a GET with the report-type filters
 * passed as query parameters (the sibling list-available routes on the same
 * /reports/api/generate base path are GET too). Issuing a POST here makes
 * Bring's gateway reject the request with 405 Method Not Allowed and an
 * empty body before the response ever carries an error envelope.
 *
 * Hardcoded to JSON: this endpoint extends AbstractJsonEndpoint, so
 * non-JSON responses would fail to parse here. The format of the
 * eventual report file is controlled separately by the parameters,
 * not by the request URL suffix.
 *
 * @extends AbstractJsonEndpoint<GenerateReportResponse>
 */
final class GenerateReportEndpoint extends AbstractJsonEndpoint
{
    /** @param array<string, mixed> $parameters */
    public function __construct(
        private readonly string $customerNumber,
        private readonly string $reportTypeId,
        private readonly array $parameters = [],
        private readonly ?Language $language = null,
    ) {
    }

    /** @return array<string, string> */
    #[\Override]
    protected function extraHeaders(): array
    {
        return $this->language === null ? [] : ['Accept-Language' => $this->language->value];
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
            'https://www.mybring.com/reports/api/generate/%s/%s.json',
            rawurlencode($this->customerNumber),
            rawurlencode($this->reportTypeId),
        );
    }

    /** Bring's documented format for `date` report parameters (DD.MM.YYYY). */
    private const DATE_FORMAT = 'd.m.Y';

    /**
     * Report filters are passed through verbatim, except:
     *
     *  - booleans: Bring expects the literal strings "true"/"false", but PHP's
     *    http_build_query would serialise a bool as 1/0, which Bring's
     *    validation rejects. Mirrors {@see ListInvoiceNumbersEndpoint}.
     *  - {@see \DateTimeInterface} values: Bring documents `date` report
     *    parameters such as fromDate/toDate as "Format: DD.MM.YYYY".
     *    http_build_query silently drops objects, so a date passed as an
     *    object never reached Bring; it is formatted as d.m.Y instead.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    protected function queryParameters(): array
    {
        return array_map(
            static fn (mixed $value): mixed => match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                $value instanceof \DateTimeInterface => $value->format(self::DATE_FORMAT),
                default => $value,
            },
            $this->parameters,
        );
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): GenerateReportResponse
    {
        return GenerateReportResponse::fromArray($decoded);
    }
}
