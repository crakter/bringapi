<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Reports;

use Bring\Api\Endpoint\Endpoint;
use Bring\Api\Enum\Language;
use Bring\Api\Enum\ReportFormat;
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
 * GET https://www.mybring.com/reports/api/report/{reportId}.{xml|xlsx|csv} (raw body)
 *
 * "Get report" returns the generated file. Bring documents XML
 * (Accept: application/xml), Excel (application/vnd.openxmlformats-
 * officedocument.spreadsheetml.sheet) and CSV delivered as a ZIP archive
 * (application/zip). With `compress=true` the XML report comes as a ZIP
 * archive as well.
 *
 * @implements Endpoint<string>
 */
final class DownloadEndpoint implements Endpoint
{
    public function __construct(
        private readonly string $reportId,
        private readonly ReportFormat $format = ReportFormat::XML,
        private readonly bool $compress = false,
        private readonly ?Language $language = null,
    ) {
        if ($compress && $format !== ReportFormat::XML) {
            throw new InvalidArgumentException(
                'DownloadEndpoint: compress is only supported for the XML report format.',
            );
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    /**
     * Closest {@see AcceptType}. AcceptType has no case for xlsx or zip yet,
     * so {@see buildRequest()} sends {@see ReportFormat::mimeType()}, which
     * is the value Bring documents for each format.
     */
    #[\Override]
    public function accept(): AcceptType
    {
        return match ($this->format) {
            ReportFormat::JSON => AcceptType::JSON,
            ReportFormat::HTML => AcceptType::HTML,
            ReportFormat::XLS, ReportFormat::XLSX => AcceptType::XLS,
            ReportFormat::XML, ReportFormat::CSV => AcceptType::XML,
        };
    }

    #[\Override]
    public function uri(UriFactoryInterface $uris): UriInterface
    {
        $uri = $uris->createUri(sprintf(
            'https://www.mybring.com/reports/api/report/%s.%s',
            rawurlencode($this->reportId),
            $this->format->extension(),
        ));

        return $this->compress ? $uri->withQuery('compress=true') : $uri;
    }

    #[\Override]
    public function buildRequest(
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
        UriFactoryInterface $uris,
    ): RequestInterface {
        $request = $requests
            ->createRequest($this->method()->value, $this->uri($uris))
            ->withHeader('Accept', $this->format->mimeType());

        return $this->language === null
            ? $request
            : $request->withHeader('Accept-Language', $this->language->value);
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): string
    {
        return (string) $response->getBody();
    }
}
