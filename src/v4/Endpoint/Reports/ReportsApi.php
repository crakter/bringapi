<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Enum\Language;
use Bring\Api\Enum\ReportFormat;
use Bring\Api\Http\Transport;

/**
 * Reports API — https://developer.bring.com/api/reports/.
 *
 * Rate limiting (since 17 June 2024) applies to creating reports
 * ({@see generate()}): each user may have at most 20 report requests in
 * progress at once and must wait for one to finish before creating another,
 * and repeating identical requests in a short time is throttled too. Either
 * way Bring answers HTTP 429 at once; the default retry decorator retries
 * a few times before it surfaces as a
 * {@see \Bring\Api\Exception\BringApiException}. The library does not
 * enforce these limits; pace report creation yourself.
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
     * Bring is retiring several report type IDs (parcel status reports in
     * January 2027, two cargo economy reports in May 2027, the old emission
     * reports); {@see ReportType::replacementsFor()} names their successors.
     *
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
