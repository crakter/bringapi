<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

/**
 * Accept values Bring allows when fetching a document: documents are either
 * JSON or PDF, or any (the document's own type).
 */
enum DocumentFormat: string
{
    case ANY = '*/*';
    case JSON = 'application/json';
    case PDF = 'application/pdf';
}
