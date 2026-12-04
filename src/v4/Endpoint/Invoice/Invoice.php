<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Invoice;

/**
 * One entry of the Invoice API's invoice list ("InvoiceDetails").
 *
 * Values are kept as Bring sends them: amounts are decimal strings
 * ("-386.25") so no precision is lost, and dates are strings because Bring
 * mixes formats ("31.12.2019" and "2022-06-29" both occur in its examples).
 * Every field is nullable: Bring's own examples omit fields its schema
 * marks as required.
 */
final class Invoice
{
    public const AVAILABILITY_YES = 'YES';
    public const AVAILABILITY_NO = 'NO';
    public const AVAILABILITY_PARTLY = 'PARTLY';

    public function __construct(
        public readonly ?string $invoiceNumber,
        public readonly ?string $customerNumber,
        public readonly ?string $invoiceDate,
        public readonly ?string $dueDate,
        public readonly ?string $totalAmount,
        public readonly ?string $amount,
        public readonly ?string $taxAmount,
        public readonly ?string $currency,
        /** E.g. "Invoice" or "Credit note". */
        public readonly ?string $type,
        /** E.g. "Open" or "Closed". */
        public readonly ?string $status,
        public readonly ?string $invoiceIssuer,
        public readonly ?string $batchSource,
        /** YES, NO or PARTLY. */
        public readonly ?string $invoiceProcessed,
        /** YES, NO or PARTLY. */
        public readonly ?string $specificationAvailability,
        public readonly ?bool $invoiceSpecificationAvailable,
        /** Report type ID for the invoice specification (Reports API), e.g. "specified_invoice_customer_master". */
        public readonly ?string $specInvoiceReportId,
        public readonly ?string $parentInvoiceNumber,
        /** @var list<string> */
        public readonly array $parentInvoiceNumberList,
        public readonly ?int $attachmentCount,
        public readonly ?bool $invalidPdfLink,
        public readonly ?string $supportCaseNumber,
        public readonly ?string $supportCaseUrl,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $parents = [];
        if (isset($a['parentInvoiceNumberList']) && is_array($a['parentInvoiceNumberList'])) {
            foreach ($a['parentInvoiceNumberList'] as $number) {
                if (is_scalar($number)) {
                    $parents[] = (string) $number;
                }
            }
        }

        return new self(
            invoiceNumber: self::str($a, 'invoiceNumber'),
            customerNumber: self::str($a, 'customerNumber'),
            invoiceDate: self::str($a, 'invoiceDate'),
            dueDate: self::str($a, 'dueDate'),
            totalAmount: self::str($a, 'totalAmount'),
            amount: self::str($a, 'amount'),
            taxAmount: self::str($a, 'taxAmount'),
            currency: self::str($a, 'currency'),
            type: self::str($a, 'type'),
            status: self::str($a, 'status'),
            invoiceIssuer: self::str($a, 'invoiceIssuer'),
            batchSource: self::str($a, 'batchSource'),
            invoiceProcessed: self::str($a, 'invoiceProcessed'),
            specificationAvailability: self::str($a, 'specificationAvailability'),
            invoiceSpecificationAvailable: self::bool($a, 'invoiceSpecificationAvailable'),
            specInvoiceReportId: self::str($a, 'specInvoiceReportId'),
            parentInvoiceNumber: self::str($a, 'parentInvoiceNumber'),
            parentInvoiceNumberList: $parents,
            attachmentCount: isset($a['attachmentCount']) && is_numeric($a['attachmentCount']) ? (int) $a['attachmentCount'] : null,
            invalidPdfLink: self::bool($a, 'invalidPdfLink'),
            supportCaseNumber: self::str($a, 'supportCaseNumber'),
            supportCaseUrl: self::str($a, 'supportCaseUrl'),
            raw: $a,
        );
    }

    /** @param array<mixed, mixed> $a */
    private static function str(array $a, string $key): ?string
    {
        $value = $a[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    /** @param array<mixed, mixed> $a */
    private static function bool(array $a, string $key): ?bool
    {
        $value = $a[$key] ?? null;
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        return null;
    }
}
