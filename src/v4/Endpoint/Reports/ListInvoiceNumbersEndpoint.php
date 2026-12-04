<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/invoicearchive/api/invoices/{customerNumber}.json
 *
 * Bring's Invoice API ("List of all Invoices"). The path parameter is the
 * API customer number. By default Bring returns the invoices of the last
 * 65 days; the fromDate/toDate query parameters (dd.mm.yyyy, not ISO 8601)
 * give access to the last 365 days.
 *
 *   $bring->reports()->listInvoiceNumbers(
 *       'PARCELS_NORWAY-00012341234',
 *       fromDate: new \DateTimeImmutable('-1 month'),
 *       toDate: new \DateTimeImmutable(),
 *   );
 *
 * @deprecated Use {@see \Bring\Api\Endpoint\Invoice\ListInvoicesEndpoint}, which
 *             parses the response into typed invoices.
 *
 * @extends AbstractJsonEndpoint<GenericReportResponse>
 */
final class ListInvoiceNumbersEndpoint extends AbstractJsonEndpoint
{
    /** Bring's documented date format for this endpoint. */
    private const DATE_FORMAT = 'd.m.Y';

    public function __construct(
        private readonly string $customerNumberOrGroupId,
        private readonly ?\DateTimeInterface $fromDate = null,
        private readonly ?\DateTimeInterface $toDate = null,
        private readonly ?bool $onlyWithSpecification = null,
        private readonly ?bool $onlyProcessed = null,
    ) {
        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            throw new \Bring\Api\Exception\InvalidArgumentException(
                'ListInvoiceNumbersEndpoint: fromDate must be on or before toDate.',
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
        return sprintf(
            'https://www.mybring.com/invoicearchive/api/invoices/%s.json',
            rawurlencode($this->customerNumberOrGroupId),
        );
    }

    /** @return array<string, string> */
    #[\Override]
    protected function queryParameters(): array
    {
        $q = [];
        if ($this->fromDate !== null) {
            $q['fromDate'] = $this->fromDate->format(self::DATE_FORMAT);
        }
        if ($this->toDate !== null) {
            $q['toDate'] = $this->toDate->format(self::DATE_FORMAT);
        }
        if ($this->onlyWithSpecification !== null) {
            $q['invoicesWithSpecification'] = $this->onlyWithSpecification ? 'true' : 'false';
        }
        if ($this->onlyProcessed !== null) {
            $q['onlyProcessedInvoices'] = $this->onlyProcessed ? 'true' : 'false';
        }

        return $q;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): GenericReportResponse
    {
        return GenericReportResponse::fromArray($decoded);
    }
}
