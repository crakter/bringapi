<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Invoice;

use Bring\Api\Http\Transport;

/**
 * Invoice API — https://developer.bring.com/api/invoice/.
 *
 * Lists a customer's invoices and downloads them as PDF. Bring rate-limits this API: a 429 answer
 * carries a Retry-After header, and repeated identical requests in a short
 * time should be avoided.
 */
final class InvoiceApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Without a date range Bring returns the invoices of the last 65 days;
     * pass fromDate/toDate (inclusive, sent as dd.mm.yyyy) to reach back up
     * to 365 days.
     *
     * @param string    $customerNumber        The API customer number.
     * @param bool|null $onlyWithSpecification Only invoices with an available specification.
     * @param bool|null $onlyProcessed         Only invoices that have been processed.
     */
    public function listInvoices(
        string $customerNumber,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null,
        ?bool $onlyWithSpecification = null,
        ?bool $onlyProcessed = null,
    ): InvoiceList {
        return $this->transport->send(new ListInvoicesEndpoint(
            $customerNumber,
            $fromDate,
            $toDate,
            $onlyWithSpecification,
            $onlyProcessed,
        ));
    }

    /**
     * Downloads one invoice as PDF and returns the raw bytes.
     *
     * @param string $customerNumber The API customer number.
     * @param string $invoiceNumber  E.g. {@see Invoice::$invoiceNumber} from {@see listInvoices()}.
     */
    public function downloadPdf(string $customerNumber, string $invoiceNumber): string
    {
        return $this->transport->send(new InvoicePdfEndpoint($customerNumber, $invoiceNumber));
    }
}
