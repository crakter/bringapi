<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Enum\Language;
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
     * @param Language|null        $language   Sent as Accept-Language (Bring documents en and no).
     */
    public function generate(
        string $customerNumber,
        string $reportTypeId,
        array $parameters = [],
        ?Language $language = null,
    ): GenerateReportResponse {
        return $this->transport->send(new GenerateReportEndpoint($customerNumber, $reportTypeId, $parameters, $language));
    }

    /** @param Language|null $language Sent as Accept-Language (Bring documents en and no). */
    public function status(string $reportId, ?Language $language = null): ReportStatusResponse
    {
        return $this->transport->send(new StatusEndpoint($reportId, $language));
    }

    /**
     * Returns the generated report file as raw bytes: XML (default), Excel
     * .xlsx, or CSV inside a ZIP archive.
     *
     * @param bool          $compress XML only: have Bring deliver the XML report as a ZIP archive
     * @param Language|null $language Sent as Accept-Language (Bring documents en and no).
     */
    public function download(
        string $reportId,
        ReportFormat $format = ReportFormat::XML,
        bool $compress = false,
        ?Language $language = null,
    ): string {
        return $this->transport->send(new DownloadEndpoint($reportId, $format, $compress, $language));
    }

    /**
     * Lists invoices from Bring's Invoice API (invoice archive).
     *
     * Without a date range Bring returns the invoices of the last 65 days.
     * Pass {@see \DateTimeInterface} bounds (sent as dd.mm.yyyy) to reach
     * further back; Bring gives access to the last 365 days.
     *
     * @deprecated The invoice list belongs to Bring's Invoice API; use
     *             {@see \Bring\Api\Endpoint\Invoice\InvoiceApi::listInvoices()},
     *             which returns typed {@see \Bring\Api\Endpoint\Invoice\Invoice} entries.
     *
     * @param string    $customerNumberOrGroupId The API customer number
     *                                           (Bring's {customerNumber} path parameter).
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
