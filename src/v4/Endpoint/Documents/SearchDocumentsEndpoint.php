<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

use Bring\Api\Endpoint\AbstractJsonEndpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\HttpMethod;

/**
 * GET https://www.mybring.com/document-search/api/v1/search/{customerNumber}
 *
 * Documents API "Search for documents". Bring requires at least one search
 * parameter besides the customer number, and a date interval
 * (dateArchivedFrom/dateArchivedTo, yyyy-MM-dd) of at most 100 days; both
 * are checked here before anything is sent.
 *
 * @extends AbstractJsonEndpoint<DocumentSearchResult>
 */
final class SearchDocumentsEndpoint extends AbstractJsonEndpoint
{
    /** Bring's documented maximum date interval. */
    public const MAX_DATE_RANGE_DAYS = 100;

    private const DATE_FORMAT = 'Y-m-d';

    public function __construct(
        private readonly string $customerNumber,
        private readonly ?string $customsDeclarationNumber = null,
        private readonly ?string $orderNumber = null,
        private readonly ?string $shipmentNumber = null,
        private readonly ?string $packageNumber = null,
        private readonly ?\DateTimeInterface $dateArchivedFrom = null,
        private readonly ?\DateTimeInterface $dateArchivedTo = null,
    ) {
        if ($customerNumber === '') {
            throw new InvalidArgumentException('SearchDocumentsEndpoint: customerNumber must not be empty.');
        }
        if ($this->queryParameters() === []) {
            throw new InvalidArgumentException(
                'SearchDocumentsEndpoint: Bring requires at least one search parameter besides the customer number '
                . '(customsDeclarationNumber, orderNumber, shipmentNumber, packageNumber, dateArchivedFrom or dateArchivedTo).',
            );
        }
        if ($dateArchivedFrom !== null && $dateArchivedTo !== null) {
            $from = self::day($dateArchivedFrom);
            $to = self::day($dateArchivedTo);
            if ($from > $to) {
                throw new InvalidArgumentException(
                    'SearchDocumentsEndpoint: dateArchivedFrom must be on or before dateArchivedTo.',
                );
            }
            $days = $from->diff($to)->days;
            if (is_int($days) && $days > self::MAX_DATE_RANGE_DAYS) {
                throw new InvalidArgumentException(sprintf(
                    'SearchDocumentsEndpoint: the date interval spans %d days; Bring allows at most %d.',
                    $days,
                    self::MAX_DATE_RANGE_DAYS,
                ));
            }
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
            'https://www.mybring.com/document-search/api/v1/search/%s',
            rawurlencode($this->customerNumber),
        );
    }

    /** @return array<string, string> */
    #[\Override]
    protected function queryParameters(): array
    {
        $q = array_filter(
            [
                'customsDeclarationNumber' => $this->customsDeclarationNumber,
                'orderNumber' => $this->orderNumber,
                'shipmentNumber' => $this->shipmentNumber,
                'packageNumber' => $this->packageNumber,
                'dateArchivedFrom' => $this->dateArchivedFrom?->format(self::DATE_FORMAT),
                'dateArchivedTo' => $this->dateArchivedTo?->format(self::DATE_FORMAT),
            ],
            static fn (?string $value): bool => $value !== null && $value !== '',
        );

        return $q;
    }

    /** @param array<mixed, mixed> $decoded */
    #[\Override]
    protected function parseDecoded(array $decoded): DocumentSearchResult
    {
        return DocumentSearchResult::fromArray($decoded);
    }

    /** The calendar day of $date (in its own time zone), at midnight UTC. */
    private static function day(\DateTimeInterface $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date->format(self::DATE_FORMAT), new \DateTimeZone('UTC'));
    }
}
