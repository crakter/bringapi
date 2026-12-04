<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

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
 * GET the delivery signature image an event links to — returns the raw
 * image bytes.
 *
 * Bring's tracking API surfaces the signature on delivery events as
 * `eventSet[].recipientSignature.linkToImage` (see
 * {@see TrackedEvent::$signatureLink}), a *relative* link such as
 * `api/parcel-hub/signature?consignmentItemNumber=TESTPACKAGEDELIVERED&imageName=imageName`.
 * Bring's documentation does not say which host serves it; relative links
 * are resolved against the Tracking API base URL
 * ({@see DEFAULT_BASE_URL}), which can be overridden. Absolute links are
 * used as they are, but only on a Bring host, since the request carries
 * the Mybring credentials.
 *
 *   $link = $tracking->latestEvent()?->signatureLink;
 *   $bytes = $bring->tracking()->signature($link);
 *
 * The request asks for `image/*`: Bring does not document the image type.
 *
 * @implements Endpoint<string>
 */
final class SignatureEndpoint implements Endpoint
{
    public const DEFAULT_BASE_URL = 'https://api.bring.com/tracking/';

    private const ACCEPT = 'image/*';

    public function __construct(
        private readonly string $signatureLinkPath,
        private readonly string $baseUrl = self::DEFAULT_BASE_URL,
    ) {
        if (trim($signatureLinkPath) === '') {
            throw new InvalidArgumentException(
                'SignatureEndpoint: signatureLinkPath must not be empty. '
                . 'Read the link from TrackedEvent::$signatureLink.',
            );
        }
        if (self::isAbsolute($signatureLinkPath) && !self::isBringHost($signatureLinkPath)) {
            throw new InvalidArgumentException(
                'SignatureEndpoint: refusing to send Mybring credentials to a non-Bring host. '
                . 'Pass the relative link from TrackedEvent::$signatureLink, or an https URL on a Bring host.',
            );
        }
    }

    #[\Override]
    public function method(): HttpMethod
    {
        return HttpMethod::GET;
    }

    /**
     * The closest {@see AcceptType}; the request itself sends
     * `Accept: image/*` because Bring does not document the image type.
     */
    #[\Override]
    public function accept(): AcceptType
    {
        return AcceptType::PNG;
    }

    /**
     * Full URL — useful when you want to render the signature in an
     * already-authenticated UI via `<img src="…">` instead of fetching
     * the bytes in PHP.
     */
    public function url(): string
    {
        $link = trim($this->signatureLinkPath);
        if (self::isAbsolute($link)) {
            return $link;
        }

        // Exactly one separator, whether or not the link or the base
        // carries a slash at the joint.
        return rtrim($this->baseUrl, '/') . '/' . ltrim($link, '/');
    }

    #[\Override]
    public function uri(UriFactoryInterface $uris): UriInterface
    {
        return $uris->createUri($this->url());
    }

    #[\Override]
    public function buildRequest(
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
        UriFactoryInterface $uris,
    ): RequestInterface {
        return $requests
            ->createRequest($this->method()->value, $this->uri($uris))
            ->withHeader('Accept', self::ACCEPT);
    }

    #[\Override]
    public function parseResponse(ResponseInterface $response): string
    {
        return (string) $response->getBody();
    }

    private static function isAbsolute(string $link): bool
    {
        return preg_match('#^[a-z][a-z0-9+.-]*://#i', trim($link)) === 1;
    }

    private static function isBringHost(string $url): bool
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user'])) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        foreach (['bring.com', 'mybring.com'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }

        return false;
    }
}
