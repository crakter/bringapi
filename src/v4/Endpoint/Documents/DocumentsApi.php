<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

use Bring\Api\Http\Transport;

/**
 * Documents API — https://developer.bring.com/api/documents/.
 *
 * Searches and downloads documents related to your shipments. Currently
 * Bring offers customs documents only (the ones in Mybring's customs
 * documents section), most of them as both JSON and PDF.
 *
 *   $hits = $documents->search('123456789', shipmentNumber: '123456789');
 *   foreach ($hits as $document) {
 *       $content = $documents->fetch('123456789', $document->id, $document->format());
 *       file_put_contents($document->filename ?? $document->id, $content->content);
 *   }
 */
final class DocumentsApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Give at least one criterion besides the customer number. A date
     * interval (inclusive, sent as yyyy-MM-dd) may span at most 100 days.
     */
    public function search(
        string $customerNumber,
        ?string $customsDeclarationNumber = null,
        ?string $orderNumber = null,
        ?string $shipmentNumber = null,
        ?string $packageNumber = null,
        ?\DateTimeInterface $dateArchivedFrom = null,
        ?\DateTimeInterface $dateArchivedTo = null,
    ): DocumentSearchResult {
        return $this->transport->send(new SearchDocumentsEndpoint(
            $customerNumber,
            $customsDeclarationNumber,
            $orderNumber,
            $shipmentNumber,
            $packageNumber,
            $dateArchivedFrom,
            $dateArchivedTo,
        ));
    }

    /**
     * Downloads one document by the {@see Document::$id} a search returned.
     */
    public function fetch(string $customerNumber, string $id, DocumentFormat $format = DocumentFormat::ANY): DocumentContent
    {
        return $this->transport->send(new FetchDocumentEndpoint($customerNumber, $id, $format));
    }
}
