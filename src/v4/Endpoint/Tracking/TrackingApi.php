<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Tracking;

use Bring\Api\Http\Transport;

/**
 * Tracking API — https://developer.bring.com/api/tracking/.
 *
 * Since May 2024 Bring requires Mybring authentication on all tracking calls;
 * this library always sends the credentials when they are configured.
 */
final class TrackingApi
{
    public function __construct(private readonly Transport $transport)
    {
    }

    public function track(string $query): TrackingResponse
    {
        return $this->transport->send(new TrackEndpoint($query));
    }

    /**
     * Returns the raw signature image bytes.
     *
     * Pass the link Bring returns on a delivery event
     * ({@see TrackedEvent::$signatureLink}, from
     * `recipientSignature.linkToImage`), not a tracking id. Relative links
     * are resolved against $baseUrl, by default
     * {@see SignatureEndpoint::DEFAULT_BASE_URL}; Bring does not document
     * the host, so override it if Bring serves the image elsewhere.
     */
    public function signature(string $signatureLinkPath, string $baseUrl = SignatureEndpoint::DEFAULT_BASE_URL): string
    {
        return $this->transport->send(new SignatureEndpoint($signatureLinkPath, $baseUrl));
    }

    /**
     * Returns the full signature URL without fetching the bytes — useful
     * when you want to embed the signature into an already-authenticated
     * UI via `<img src="…">` and let the browser do the GET.
     *
     * Takes the same arguments as {@see signature()}.
     */
    public function signatureUrl(string $signatureLinkPath, string $baseUrl = SignatureEndpoint::DEFAULT_BASE_URL): string
    {
        return (new SignatureEndpoint($signatureLinkPath, $baseUrl))->url();
    }
}
