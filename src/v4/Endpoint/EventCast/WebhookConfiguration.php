<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Exception\InvalidArgumentException;

/**
 * Where and how Bring delivers callbacks: your URL, the content type and
 * the headers Bring adds to each request.
 *
 * Tracking-number webhooks send it as `configuration`
 * `{url, content_type, headers}`, customer-number webhooks as
 * `webhookConfiguration` `{webhookUrl, contentType, headers}`; this class
 * serves both.
 */
final class WebhookConfiguration
{
    /** Bring's documented maximum length of `url`. */
    public const MAX_URL_LENGTH = 250;

    /** Bring's documented maximum length of `content_type`. */
    public const MAX_CONTENT_TYPE_LENGTH = 40;

    /**
     * @param string              $url         your callback URL; Bring asks for a public HTTPS
     *                                         endpoint without a self-signed certificate
     * @param list<WebhookHeader> $headers     headers Bring sends with each callback
     * @param string              $contentType content type of the callbacks
     */
    public function __construct(
        public readonly string $url,
        public readonly array $headers = [],
        public readonly string $contentType = 'application/json',
    ) {
        if (trim($url) === '') {
            throw new InvalidArgumentException('WebhookConfiguration: url must not be empty.');
        }
    }

    /**
     * Checks the limits Bring documents for a new webhook. Called by the
     * request classes; webhooks Bring returns are not checked.
     *
     * @throws InvalidArgumentException
     */
    public function assertValidForRegistration(): void
    {
        $url = $this->url;
        $contentType = $this->contentType;
        if (strlen($url) > self::MAX_URL_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'WebhookConfiguration: url must be at most %d characters.',
                self::MAX_URL_LENGTH,
            ));
        }
        if (strlen($contentType) > self::MAX_CONTENT_TYPE_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'WebhookConfiguration: contentType must be at most %d characters.',
                self::MAX_CONTENT_TYPE_LENGTH,
            ));
        }
    }

    /**
     * The `configuration` object of a tracking-number webhook.
     *
     * @return array{url: string, content_type: string, headers: list<array{key: string, value?: string}>}
     */
    public function toTrackingArray(): array
    {
        return [
            'url' => $this->url,
            'content_type' => $this->contentType,
            'headers' => $this->headersToArray(),
        ];
    }

    /**
     * The `webhookConfiguration` object of a customer-number webhook.
     *
     * @return array{webhookUrl: string, contentType: string, headers: list<array{key: string, value?: string}>}
     */
    public function toCustomerArray(): array
    {
        return [
            'webhookUrl' => $this->url,
            'contentType' => $this->contentType,
            'headers' => $this->headersToArray(),
        ];
    }

    /**
     * Reads either shape. Returns null when the URL is missing, which a
     * webhook Bring returns should never be.
     *
     * @param array<mixed, mixed> $a
     */
    public static function fromArray(array $a): ?self
    {
        $url = $a['url'] ?? $a['webhookUrl'] ?? null;
        if (!is_string($url) || trim($url) === '') {
            return null;
        }
        $contentType = $a['content_type'] ?? $a['contentType'] ?? null;

        $headers = [];
        foreach (is_array($a['headers'] ?? null) ? $a['headers'] : [] as $h) {
            $header = is_array($h) ? WebhookHeader::fromArray($h) : null;
            if ($header !== null) {
                $headers[] = $header;
            }
        }

        return new self($url, $headers, is_string($contentType) ? $contentType : 'application/json');
    }

    /** @return list<array{key: string, value?: string}> */
    private function headersToArray(): array
    {
        return array_map(static fn (WebhookHeader $h): array => $h->toArray(), $this->headers);
    }
}
