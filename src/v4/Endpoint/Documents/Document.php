<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

/**
 * One hit of a Documents API search. Fetch its content with
 * {@see DocumentsApi::fetch()} and {@see $id}.
 */
final class Document
{
    public function __construct(
        public readonly string $id,
        /** "JSON" or "pdf" in Bring's examples; compare case-insensitively, or use {@see isPdf()}. */
        public readonly ?string $docType,
        public readonly ?string $filename,
        public readonly ?string $customerNumber,
        public readonly ?string $shipmentNumber,
        public readonly ?string $packageNumber,
        public readonly ?string $consignmentNumber,
        /** @var list<string> */
        public readonly array $consignmentItemNumbers,
        public readonly ?string $customsNumber,
        /** yyyy-MM-dd */
        public readonly ?string $orderDate,
        /** yyyy-MM-dd */
        public readonly ?string $uploadedDate,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->docType) === 'pdf';
    }

    public function isJson(): bool
    {
        return strtolower((string) $this->docType) === 'json';
    }

    /** Accept value matching {@see $docType}; {@see DocumentFormat::ANY} if unknown. */
    public function format(): DocumentFormat
    {
        return match (true) {
            $this->isPdf() => DocumentFormat::PDF,
            $this->isJson() => DocumentFormat::JSON,
            default => DocumentFormat::ANY,
        };
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $items = [];
        if (isset($a['consignmentItemNumbers']) && is_array($a['consignmentItemNumbers'])) {
            foreach ($a['consignmentItemNumbers'] as $item) {
                if (is_scalar($item)) {
                    $items[] = (string) $item;
                }
            }
        }

        return new self(
            id: self::str($a, 'id') ?? '',
            docType: self::str($a, 'docType'),
            filename: self::str($a, 'filename'),
            customerNumber: self::str($a, 'customerNumber'),
            shipmentNumber: self::str($a, 'shipmentNumber'),
            packageNumber: self::str($a, 'packageNumber'),
            consignmentNumber: self::str($a, 'consignmentNumber'),
            consignmentItemNumbers: $items,
            customsNumber: self::str($a, 'customsNumber'),
            orderDate: self::str($a, 'orderDate'),
            uploadedDate: self::str($a, 'uploadedDate'),
            raw: $a,
        );
    }

    /** @param array<mixed, mixed> $a */
    private static function str(array $a, string $key): ?string
    {
        $value = $a[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }
}
