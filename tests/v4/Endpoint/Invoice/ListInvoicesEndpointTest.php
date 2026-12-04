<?php

declare(strict_types=1);

namespace Bring\Api\Tests\Endpoint\Invoice;

use Bring\Api\ApiClient;
use Bring\Api\Auth\Credentials;
use Bring\Api\Endpoint\Invoice\Invoice;
use Bring\Api\Endpoint\Invoice\InvoiceApi;
use Bring\Api\Endpoint\Invoice\InvoiceList;
use Bring\Api\Endpoint\Invoice\ListInvoicesEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Tests\Support\RecordingClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ListInvoicesEndpoint::class)]
#[CoversClass(InvoiceApi::class)]
#[CoversClass(InvoiceList::class)]
#[CoversClass(Invoice::class)]
final class ListInvoicesEndpointTest extends TestCase
{
    /** "Specified invoice is available" example from Bring's Invoice API docs. */
    private const SPECIFIED_INVOICE = <<<'JSON'
        {
          "invoices": [
            {
              "attachmentCount": 0,
              "batchSource": "TMS_AMPHORA_OM",
              "currency": "NOK",
              "customerNumber": "customerNumber",
              "dueDate": "2022-06-29",
              "invoiceDate": "31.12.2019",
              "invoiceIssuer": "POSTEN_NORGE_AS",
              "invoiceNumber": "10158070",
              "invoiceProcessed": "YES",
              "invoiceSpecificationAvailable": true,
              "parentInvoiceNumber": "",
              "parentInvoiceNumberList": [],
              "specInvoiceReportId": "specified_invoice_customer_master",
              "specificationAvailability": "YES",
              "status": "Open",
              "supportCaseNumber": null,
              "supportCaseUrl": null,
              "totalAmount": "186.25",
              "type": "Invoice"
            }
          ],
          "status": "OK"
        }
        JSON;

    /** First two entries of the "Successful" example from Bring's Invoice API docs. */
    private const SUCCESSFUL = <<<'JSON'
        {
          "invoices": [
            {
              "attachmentCount": 0,
              "currency": "NOK",
              "customerNumber": "customerNumber",
              "dueDate": "28.02.2020",
              "invoiceDate": "31.12.2019",
              "invoiceIssuer": "POSTEN_NORGE_AS",
              "invoiceNumber": "10158070",
              "invoiceSpecificationAvailable": true,
              "parentInvoiceNumber": null,
              "specInvoiceReportId": "specified_invoice_customer_master",
              "status": "Open",
              "totalAmount": "386.25",
              "type": "Invoice"
            },
            {
              "attachmentCount": 0,
              "batchSource": "CRM_SF_EXT",
              "currency": "NOK",
              "customerNumber": "customerNumber",
              "dueDate": "30.01.2020",
              "invoiceDate": "30.01.2020",
              "invoiceIssuer": "POSTEN_NORGE_AS",
              "invoiceNumber": "10021151",
              "invoiceSpecificationAvailable": false,
              "parentInvoiceNumber": null,
              "specInvoiceReportId": "specified_invoice_customer_master",
              "status": "Closed",
              "totalAmount": "-75.0",
              "type": "Credit note"
            }
          ],
          "status": "OK"
        }
        JSON;

    private function api(RecordingClient $client): InvoiceApi
    {
        return new InvoiceApi(ApiClient::withCredentials(new Credentials('me@example.com', 'k'), $client)->transport());
    }

    private function client(string $body = self::SPECIFIED_INVOICE): RecordingClient
    {
        return new RecordingClient([new Response(200, ['Content-Type' => 'application/json'], $body)]);
    }

    public function testRequestWithoutFilters(): void
    {
        $client = $this->client();

        $this->api($client)->listInvoices('12345678');

        $request = $client->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://www.mybring.com/invoicearchive/api/invoices/12345678.json', (string) $request->getUri());
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
    }

    public function testFiltersUseBringsWireFormat(): void
    {
        $client = $this->client();

        $this->api($client)->listInvoices(
            '12345678',
            fromDate: new \DateTimeImmutable('2020-01-15'),
            toDate: new \DateTime('2020-01-25'),
            onlyWithSpecification: true,
            onlyProcessed: false,
        );

        self::assertSame(
            'fromDate=15.01.2020&toDate=25.01.2020&invoicesWithSpecification=true&onlyProcessedInvoices=false',
            $client->lastRequest()->getUri()->getQuery(),
        );
    }

    public function testParsesDocumentedInvoice(): void
    {
        $list = $this->api($this->client())->listInvoices('customerNumber');

        self::assertSame('OK', $list->status);
        self::assertCount(1, $list);
        $invoice = $list->invoices[0];
        self::assertSame('10158070', $invoice->invoiceNumber);
        self::assertSame('customerNumber', $invoice->customerNumber);
        self::assertSame('31.12.2019', $invoice->invoiceDate);
        self::assertSame('2022-06-29', $invoice->dueDate);
        self::assertSame('186.25', $invoice->totalAmount);
        self::assertSame('NOK', $invoice->currency);
        self::assertSame('Invoice', $invoice->type);
        self::assertSame('Open', $invoice->status);
        self::assertSame('POSTEN_NORGE_AS', $invoice->invoiceIssuer);
        self::assertSame('TMS_AMPHORA_OM', $invoice->batchSource);
        self::assertSame(Invoice::AVAILABILITY_YES, $invoice->invoiceProcessed);
        self::assertSame(Invoice::AVAILABILITY_YES, $invoice->specificationAvailability);
        self::assertTrue($invoice->invoiceSpecificationAvailable);
        self::assertSame('specified_invoice_customer_master', $invoice->specInvoiceReportId);
        self::assertSame('', $invoice->parentInvoiceNumber);
        self::assertSame([], $invoice->parentInvoiceNumberList);
        self::assertSame(0, $invoice->attachmentCount);
        self::assertNull($invoice->supportCaseNumber);
        self::assertNull($invoice->supportCaseUrl);
        self::assertNull($invoice->invalidPdfLink);
    }

    public function testParsesEntriesThatOmitOptionalFields(): void
    {
        $list = $this->api($this->client(self::SUCCESSFUL))->listInvoices('customerNumber');

        self::assertCount(2, $list);
        [$first, $creditNote] = $list->invoices;
        self::assertNull($first->batchSource);
        self::assertNull($first->invoiceProcessed);
        self::assertNull($first->parentInvoiceNumber);
        self::assertSame('Credit note', $creditNote->type);
        self::assertSame('-75.0', $creditNote->totalAmount);
        self::assertFalse($creditNote->invoiceSpecificationAvailable);
        self::assertSame(['10158070', '10021151'], array_map(
            static fn (Invoice $i): ?string => $i->invoiceNumber,
            iterator_to_array($list),
        ));
    }

    public function testRejectsInvertedDateRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ListInvoicesEndpoint('1', new \DateTimeImmutable('2020-02-01'), new \DateTimeImmutable('2020-01-01'));
    }

    public function testRejectsEmptyCustomerNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ListInvoicesEndpoint('');
    }
}
