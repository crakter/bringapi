<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Invoice;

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
 * GET https://www.mybring.com/invoicearchive/pdf/{customerNumber}/{invoiceNumber}.pdf
 *
 * Invoice API "Invoice PDF download endpoint": returns the raw PDF bytes
 * (application/pdf).
 *
 *   $pdf = $invoiceApi->downloadPdf('12345678', '10158070');
 *   file_put_contents('10158070.pdf', $pdf);
 *
 * @implements Endpoint<string>
 */
final class InvoicePdfEndpoint implements Endpoint
{
    public const MIME_TYPE = 'application/pdf';

    public function __construct(
        private readonly string $customerNumber,
        private readonly string $invoiceNumber,
    ) {
        if ($customerNumber === '' || $invoiceNumber === '') {
            throw new InvalidArgumentException(
                'InvoicePdfEndpoint: customerNumber and invoiceNumber must not be empty.',
            );
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    /**
     * AcceptType has no PDF case yet; {@see buildRequest()} sends
     * {@see self::MIME_TYPE} instead of this value.
     */
    #[\Override]
    public function accept(): AcceptType
    {
        return AcceptType::JSON;
    }

    #[\Override]
    public function uri(UriFactoryInterface $uris): UriInterface
    {
        return $uris->createUri(sprintf(
            'https://www.mybring.com/invoicearchive/pdf/%s/%s.pdf',
            rawurlencode($this->customerNumber),
            rawurlencode($this->invoiceNumber),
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
            ->withHeader('Accept', self::MIME_TYPE);
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): string
    {
        return (string) $response->getBody();
    }
}
