<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\EventCast;

use Bring\Api\Exception\InvalidArgumentException;
use Bring\Api\Exception\WebhookVerificationException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Reads the callbacks Bring POSTs to your webhook URL.
 *
 * Bring does not sign callbacks. Its documented way to authenticate them
 * is a header of your choice, registered with the webhook
 * ({@see WebhookHeader}) and sent by Bring on every callback. Give the
 * same header name and value here and {@see receive()} rejects requests
 * without it, comparing in constant time:
 *
 *   // registration
 *   new WebhookConfiguration($url, [new WebhookHeader('x-webhook-secret', $secret)]);
 *
 *   // your callback controller
 *   $receiver = new WebhookReceiver('x-webhook-secret', $secret);
 *   try {
 *       $event = $receiver->receive($psr7ServerRequest);
 *   } catch (WebhookVerificationException) {
 *       // answer 401
 *   }
 *
 * Bring retries a failed callback twice, 30 minutes apart, and a last
 * time an hour later.
 */
final class WebhookReceiver
{
    public const CORRELATION_HEADER = 'X-bring-Correlation';

    /**
     * @param string|null $secretHeader name of the header you registered (case-insensitive)
     * @param string|null $secret       its value; give both or neither
     */
    public function __construct(
        private readonly ?string $secretHeader = null,
        #[\SensitiveParameter]
        private readonly ?string $secret = null,
    ) {
        if (($secretHeader === null) !== ($secret === null)) {
            throw new InvalidArgumentException('WebhookReceiver: give both the secret header name and its value, or neither.');
        }
        if ($secretHeader !== null && (trim($secretHeader) === '' || $secret === '')) {
            throw new InvalidArgumentException('WebhookReceiver: the secret header name and value must not be empty.');
        }
    }

    /**
     * True when the request carries the configured secret header with the
     * expected value (constant-time comparison), or when no secret is
     * configured.
     */
    public function isAuthentic(ServerRequestInterface $request): bool
    {
        if ($this->secretHeader === null || $this->secret === null) {
            return true;
        }
        $values = $request->getHeader($this->secretHeader);
        if (count($values) !== 1) {
            return false;
        }

        return hash_equals($this->secret, $values[0]);
    }

    /**
     * Verifies the secret header (when configured) and parses the body.
     *
     * @throws WebhookVerificationException when the secret header is missing or wrong
     * @throws InvalidArgumentException     when the body is not a callback payload
     */
    public function receive(ServerRequestInterface $request): WebhookEvent
    {
        if (!$this->isAuthentic($request)) {
            throw new WebhookVerificationException(sprintf(
                'The webhook request does not carry the expected %s header.',
                (string) $this->secretHeader,
            ));
        }

        $correlation = $request->getHeaderLine(self::CORRELATION_HEADER);

        return self::parse((string) $request->getBody(), $correlation === '' ? null : $correlation);
    }

    /**
     * Parses a callback body. Does not verify anything: use
     * {@see receive()} for requests that reach your URL.
     *
     * @throws InvalidArgumentException when the body is not a callback payload
     */
    public static function parse(string $json, ?string $correlationId = null): WebhookEvent
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidArgumentException('Event Cast callback: the body is not valid JSON.', 0, $e);
        }
        if (!is_array($decoded) || array_is_list($decoded) || !is_string($decoded['status'] ?? null)) {
            throw new InvalidArgumentException('Event Cast callback: expected a JSON object with a status.');
        }

        return WebhookEvent::fromArray($decoded, $correlationId);
    }
}
