<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Invoice;

/**
 * Answer of the Invoice API's "List of all Invoices":
 * `{"invoices": [ ... ], "status": "OK"}`.
 *
 * @implements \IteratorAggregate<int, Invoice>
 */
final class InvoiceList implements \IteratorAggregate, \Countable
{
    public function __construct(
        /** @var list<Invoice> */
        public readonly array $invoices,
        public readonly ?string $status,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $invoices = [];
        if (isset($decoded['invoices']) && is_array($decoded['invoices'])) {
            foreach ($decoded['invoices'] as $invoice) {
                if (is_array($invoice)) {
                    $invoices[] = Invoice::fromArray($invoice);
                }
            }
        }
        $status = $decoded['status'] ?? null;

        return new self(
            invoices: $invoices,
            status: is_scalar($status) ? (string) $status : null,
            raw: $decoded,
        );
    }

    /** @return \ArrayIterator<int, Invoice> */
    #[\Override]
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->invoices);
    }

    #[\Override]
    public function count(): int
    {
        return count($this->invoices);
    }
}
