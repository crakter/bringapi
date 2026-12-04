<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

use Bring\Api\Endpoint\Endpoint;
use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Http\AcceptType;
use Bring\Api\Http\HttpMethod;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;

/**
 * GET https://www.mybring.com/document-search/api/v1/document/{customerNumber}/{id}
 *
 * Documents API "Fetch document by id". Returns the document as it is
 * stored (JSON or PDF); Bring accepts Accept: application/json,
 * application/pdf or *\/*.
 *
 * @implements Endpoint<DocumentContent>
 */
final class FetchDocumentEndpoint implements Endpoint
{
    public function __construct(
        private readonly string $customerNumber,
        private readonly string $id,
        private readonly DocumentFormat $format = DocumentFormat::ANY,
    ) {
        if ($customerNumber === '' || $id === '') {
            throw new InvalidArgumentException('FetchDocumentEndpoint: customerNumber and id must not be empty.');
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    #[\Override]
    public function accept(): AcceptType
    {
        return match ($this->format) {
            DocumentFormat::ANY => AcceptType::ANY,
            DocumentFormat::JSON => AcceptType::JSON,
            DocumentFormat::PDF => AcceptType::PDF,
        };
    }

    #[\Override]
    public function uri(UriFactoryInterface $uris): UriInterface
    {
        return $uris->createUri(sprintf(
            'https://www.mybring.com/document-search/api/v1/document/%s/%s',
            rawurlencode($this->customerNumber),
            rawurlencode($this->id),
        ));
    }

    #[\Override]
    public function buildRequest(
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
        UriFactoryInterface $uris,
    ): RequestInterface {
        return $requests
            ->createRequest($this->method()->value, $this->uri($uris))
            ->withHeader('Accept', $this->accept()->value);
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): DocumentContent
    {
        $contentType = $response->getHeaderLine('Content-Type');

        return new DocumentContent(
            (string) $response->getBody(),
            $contentType === '' ? null : $contentType,
        );
    }
}
