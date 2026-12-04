<?php

declare(strict_types=1);

namespace Bring\Api\Exception;

use Psr\Http\Message\ResponseInterface;

/**
 * Bring returned a non-2xx response. The raw response body is NOT embedded
 * into ::getMessage() — Bring sometimes echoes credentials back. Callers
 * that want the body can call ::getResponse().
 */
final class BringApiException extends \RuntimeException implements BringException
{
    private readonly ?ResponseInterface $response;

    /** @param list<BringApiError> $errors */
    public function __construct(
        private readonly int $statusCode,
        private readonly array $errors,
        ?ResponseInterface $response = null,
        ?\Throwable $previous = null,
    ) {
        $this->response = $response;
        $first = $errors[0] ?? null;
        $msg = sprintf(
            'Bring API returned HTTP %d%s',
            $statusCode,
            $first === null
                ? '.'
                : sprintf(' (%s: %s)', $first->code ?: '-', $first->message),
        );
        parent::__construct($msg, 0, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return list<BringApiError> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getResponse(): ?ResponseInterface
    {
        return $this->response;
    }

    /**
     * Parse a Bring error envelope from a response. Each Bring API has its own
     * shape; the JSON ones recognised are:
     *   {"errors":[{"code","description"|"message"|"messages":[{"lang","message"}]}]}   Pickup, generic
     *   {"messages":[{"code","description","messageType"}]}
     *   {"consignments":[{"errors":[{"code","messages":[…],"uniqueId"}]}]}             Booking
     *   {"fieldErrors":[{"code","message","field"}]}                                    Shipping Guide
     *   {"parameterErrors":[{"parameter","error"}]}                                     Pickup Point
     *   {"validationErrors":[{"code","message","field"}]}                               Pickup options
     *   {"consignmentSet":[{"error":{"code","message","system"}}]}                      Tracking
     *   {"responsePropertiesType"|"ResponsePropertiescgaran":{"errorType":{…}}}           Order Management
     *   {"status","error":{"message"}}                                                  Pickup modify/cancel
     *   {"reason"?,"status","uuid"?}                                                    Event Cast
     *   {"code","message"|"description","title"}                                        Modify Delivery, Address
 *   {"body":{"code","message","title"},"status"}                                    Modify Delivery city lookup
     *   [{"code","description"}] or ["CODE", …]                                         Address, Postal Code
     *   XML : <error><code>X</code><description>Y</description></error>
     * Falls back to a single synthetic error when parsing fails.
     */
    public static function fromResponse(ResponseInterface $response, ?\Throwable $previous = null): self
    {
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $errors = [];

        if ($body !== '') {
            $contentType = strtolower($response->getHeaderLine('Content-Type'));
            if (str_contains($contentType, 'json') || (str_starts_with(trim($body), '{') || str_starts_with(trim($body), '['))) {
                $decoded = json_decode($body, true);
                if (is_array($decoded)) {
                    $errors = self::parseJsonErrors($decoded);
                }
            } elseif (str_contains($contentType, 'xml') || str_starts_with(trim($body), '<')) {
                $previousErrors = libxml_use_internal_errors(true);
                try {
                    $xml = @simplexml_load_string($body);
                    if ($xml !== false) {
                        foreach ($xml->xpath('//error') ?: [] as $errNode) {
                            // SimpleXMLElement always returns a SimpleXMLElement for child
                            // accesses (empty when absent), so no null-coalesce is needed.
                            $errors[] = new BringApiError(
                                (string) $errNode->code,
                                (string) $errNode->description,
                                null,
                            );
                        }
                    }
                } finally {
                    libxml_clear_errors();
                    libxml_use_internal_errors($previousErrors);
                }
            }
        }

        if ($errors === []) {
            // No recognised error envelope. Surface a snippet of the raw body
            // so the actual Bring rejection reason isn't lost — without this,
            // unfamiliar 4xx shapes (plain text, HTML, JSON envelopes other
            // than errors/messages) collapse to "no parsable error body" and
            // the operator has nothing to act on. The body is redacted and
            // truncated; the parseable-envelope path is unchanged so the
            // "Bring sometimes echoes credentials" guarantee on getMessage()
            // still holds for the case it was written for.
            $snippet = self::redactBodySnippet($body);
            $errors[] = new BringApiError(
                '',
                $snippet === ''
                    ? sprintf('HTTP %d (empty error body)', $status)
                    : sprintf('HTTP %d: %s', $status, $snippet),
                null,
            );
        }

        return new self($status, $errors, $response, $previous);
    }

    /**
     * @param array<mixed, mixed> $decoded
     * @return list<BringApiError>
     */
    private static function parseJsonErrors(array $decoded): array
    {
        if (array_is_list($decoded)) {
            return self::parseErrorList($decoded);
        }

        foreach (['errors', 'messages', 'fieldErrors', 'validationErrors'] as $key) {
            if (isset($decoded[$key]) && is_array($decoded[$key]) && $decoded[$key] !== []) {
                return self::parseErrorList($decoded[$key]);
            }
        }

        $errors = [];
        foreach (self::listOf($decoded['parameterErrors'] ?? null) as $err) {
            $errors[] = new BringApiError(
                '',
                self::str($err['error'] ?? ''),
                null,
                isset($err['parameter']) ? self::str($err['parameter']) : null,
            );
        }
        foreach (self::listOf($decoded['consignments'] ?? null) as $consignment) {
            $errors = [...$errors, ...self::parseErrorList(self::listOf($consignment['errors'] ?? null))];
        }
        foreach (self::listOf($decoded['consignmentSet'] ?? null) as $consignment) {
            if (isset($consignment['error']) && is_array($consignment['error'])) {
                $errors[] = self::parseErrorItem($consignment['error']);
            }
        }
        if ($errors !== []) {
            return $errors;
        }

        // Get Order spells the wrapper "ResponsePropertiescgaran" (sic, in
        // Bring's schema and examples); the packaging list uses
        // responsePropertiesType.
        $omError = $decoded['responsePropertiesType']['errorType']
            ?? $decoded['ResponsePropertiescgaran']['errorType']
            ?? null;
        if (is_array($omError)) {
            return [new BringApiError(
                self::str($omError['errorCodeType'] ?? ''),
                self::str($omError['description'] ?? ''),
            )];
        }
        if (isset($decoded['error']) && is_array($decoded['error'])) {
            return [new BringApiError(
                self::str($decoded['error']['code'] ?? ''),
                self::str($decoded['error']['message'] ?? ''),
                isset($decoded['status']) ? self::str($decoded['status']) : null,
            )];
        }
        // Some Modify Delivery lookups wrap the error in a serialised
        // response entity: {"body":{…},"headers":{},"status":"BAD_REQUEST"}.
        if (isset($decoded['body']) && is_array($decoded['body'])) {
            return self::parseJsonErrors($decoded['body']);
        }
        if (isset($decoded['reason']) || isset($decoded['uuid'])) {
            // Event Cast: {"reason","status","uuid"}; some 400s carry only uuid and status.
            return [new BringApiError(
                self::str($decoded['status'] ?? ''),
                self::str($decoded['reason'] ?? ''),
                null,
                null,
                isset($decoded['uuid']) ? self::str($decoded['uuid']) : null,
            )];
        }
        if (isset($decoded['code']) && (isset($decoded['message']) || isset($decoded['description']))) {
            return [self::parseErrorItem($decoded)];
        }

        return [];
    }

    /**
     * @param array<mixed, mixed> $items
     * @return list<BringApiError>
     */
    private static function parseErrorList(array $items): array
    {
        $errors = [];
        foreach ($items as $item) {
            if (is_string($item)) {
                $errors[] = new BringApiError($item, $item);
            } elseif (is_array($item)) {
                $errors[] = self::parseErrorItem($item);
            }
        }

        return $errors;
    }

    /** @param array<mixed, mixed> $err */
    private static function parseErrorItem(array $err): BringApiError
    {
        $message = $err['description'] ?? $err['message'] ?? null;
        if ($message === null && isset($err['messages']) && is_array($err['messages'])) {
            $message = self::pickMessage($err['messages']);
        }
        $type = $err['messageType'] ?? $err['title'] ?? $err['system'] ?? null;

        return new BringApiError(
            self::str($err['code'] ?? $err['errorCode'] ?? ''),
            self::str($message ?? ''),
            $type !== null ? self::str($type) : null,
            isset($err['field']) && $err['field'] !== '' ? self::str($err['field']) : null,
            isset($err['uniqueId']) ? self::str($err['uniqueId']) : null,
        );
    }

    /**
     * Bring's multi-language message lists: [{"lang":"en","message":"…"}, …].
     * Prefer English, else the first entry.
     *
     * @param array<mixed, mixed> $messages
     */
    private static function pickMessage(array $messages): ?string
    {
        $first = null;
        foreach ($messages as $m) {
            if (!is_array($m) || !isset($m['message'])) {
                continue;
            }
            if (strtolower(self::str($m['lang'] ?? '')) === 'en') {
                return self::str($m['message']);
            }
            $first ??= self::str($m['message']);
        }

        return $first;
    }

    /** @return list<array<mixed, mixed>> */
    private static function listOf(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Trim, single-line, truncate and redact obvious credential-shaped values
     * from a response body so it's safe to embed in an exception message.
     */
    private static function redactBodySnippet(string $body): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        // Collapse whitespace so multi-line HTML/JSON doesn't blow up logs.
        $body = (string) preg_replace('/\s+/u', ' ', $body);

        // Redact common credential shapes: JSON "key":"value", form key=value,
        // and Authorization-style header values. Match key names case-insensitively.
        $sensitive = '(?:api[_-]?key|apikey|x-mybring-api-key|authorization|password|secret|token)';
        $body = (string) preg_replace(
            '/"(' . $sensitive . ')"\s*:\s*"[^"]*"/i',
            '"$1":"[REDACTED]"',
            $body,
        );
        $body = (string) preg_replace(
            '/\b(' . $sensitive . ')\s*=\s*[^&\s"\']+/i',
            '$1=[REDACTED]',
            $body,
        );

        $limit = 500;
        if (mb_strlen($body) > $limit) {
            $body = mb_substr($body, 0, $limit) . '…';
        }

        return $body;
    }
}
