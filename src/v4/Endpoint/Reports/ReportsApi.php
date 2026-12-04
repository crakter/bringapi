<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Enum\ReportFormat;
use Bring\Api\Http\Transport;

/**
 * Reports API — https://developer.bring.com/api/reports/.
 *
 * Bring's documented rate limit is 20 concurrent requests per customer; the
 * library does not enforce this — callers should pace their own polling.
 */
final class ReportsApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    public function listAvailableCustomers(): GenericReportResponse
    {
        return $this->transport->send(new ListAvailableCustomersEndpoint());
    }

    public function listAvailableReportsForCustomer(string $customerNumber): GenericReportResponse
    {
        return $this->transport->send(new ListAvailableReportsForCustomerEndpoint($customerNumber));
    }

    /**
     * @param array<string, mixed> $parameters report-type-specific filter parameters, as listed by
     *                                         {@see listAvailableReportsForCustomer()} (e.g. fromDate/toDate).
     *                                         \DateTimeInterface values are sent as DD.MM.YYYY, booleans as true/false.
     */
    public function generate(string $customerNumber, string $reportTypeId, array $parameters = []): GenerateReportResponse
    {
        return $this->transport->send(new GenerateReportEndpoint($customerNumber, $reportTypeId, $parameters));
    }

    public function status(string $reportId): ReportStatusResponse
    {
        return $this->transport->send(new StatusEndpoint($reportId));
    }

    /**
     * Returns the generated report file as raw bytes: XML (default), Excel
     * .xlsx, or CSV inside a ZIP archive.
     *
     * @param bool $compress XML only: have Bring deliver the XML report as a ZIP archive
     */
    public function download(string $reportId, ReportFormat $format = ReportFormat::XML, bool $compress = false): string
    {
        return $this->transport->send(new DownloadEndpoint($reportId, $format, $compress));
    }

    /**
     * Without a date range Bring returns every invoice on file — which is
     * the *whole archive*, not a recent slice. Pass {@see \DateTimeInterface}
     * arguments to scope the export; both bounds are inclusive and use
     * Bring's documented `d.m.Y` wire format.
     *
     * @param bool|null $onlyWithSpecification Restrict to invoices that have
     *                                         specification data available.
     * @param bool|null $onlyProcessed         Restrict to invoices Bring has
     *                                         already marked as processed.
     */
    public function listInvoiceNumbers(
        string $customerNumberOrGroupId,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null,
        ?bool $onlyWithSpecification = null,
        ?bool $onlyProcessed = null,
    ): GenericReportResponse {
        return $this->transport->send(new ListInvoiceNumbersEndpoint(
            $customerNumberOrGroupId,
            $fromDate,
            $toDate,
            $onlyWithSpecification,
            $onlyProcessed,
        ));
    }
}
