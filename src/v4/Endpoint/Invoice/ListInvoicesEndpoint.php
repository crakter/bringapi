<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Invoice;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/invoicearchive/api/invoices/{customerNumber}.json
 *
 * Invoice API "List of all Invoices". By default Bring returns the invoices
 * of the last 65 days; fromDate/toDate (dd.mm.yyyy) give access to the last
 * 365 days. Covers Parcel Domestic, Parcel International and Cargo customers.
 *
 * @extends AbstractJsonEndpoint<InvoiceList>
 */
final class ListInvoicesEndpoint extends AbstractJsonEndpoint
{
    /** Bring's documented date format for this endpoint. */
    private const DATE_FORMAT = 'd.m.Y';

    public function __construct(
        private readonly string $customerNumber,
        private readonly ?\DateTimeInterface $fromDate = null,
        private readonly ?\DateTimeInterface $toDate = null,
        private readonly ?bool $onlyWithSpecification = null,
        private readonly ?bool $onlyProcessed = null,
    ) {
        if ($customerNumber === '') {
            throw new InvalidArgumentException('ListInvoicesEndpoint: customerNumber must not be empty.');
        }
        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            throw new InvalidArgumentException('ListInvoicesEndpoint: fromDate must be on or before toDate.');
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
            rawurlencode($this->customerNumber),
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
    protected function parseDecoded(array $decoded): InvoiceList
    {
        return InvoiceList::fromArray($decoded);
    }
}
