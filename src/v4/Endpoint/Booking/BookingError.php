<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * One entry of consignments[].errors in a booking response (DtoError).
 */
final class BookingError
{
    /**
     * @param list<array{lang: ?string, message: string, details: ?string}> $messages
     */
    public function __construct(
        public readonly string $code,
        public readonly ?string $uniqueId,
        public readonly array $messages,
        public readonly ?string $consignmentCorrelationId = null,
        public readonly ?string $packageCorrelationId = null,
    ) {
    }

    /** @param array<mixed, mixed> $a */
    public static function fromArray(array $a): self
    {
        $messages = [];
        foreach (ResponseValue::listOfMaps($a['messages'] ?? null) as $m) {
            $messages[] = [
                'lang' => ResponseValue::string($m['lang'] ?? null),
                'message' => ResponseValue::string($m['message'] ?? null) ?? '',
                'details' => ResponseValue::string($m['details'] ?? null),
            ];
        }

        return new self(
            code: ResponseValue::string($a['code'] ?? null) ?? '',
            uniqueId: ResponseValue::string($a['uniqueId'] ?? null),
            messages: $messages,
            consignmentCorrelationId: ResponseValue::string($a['consignmentCorrelationId'] ?? null),
            packageCorrelationId: ResponseValue::string($a['packageCorrelationId'] ?? null),
        );
    }

    /** The English message if Bring sent one, else the first message. */
    public function message(): string
    {
        foreach ($this->messages as $m) {
            if ($m['lang'] === 'en') {
                return $m['message'];
            }
        }

        return $this->messages[0]['message'] ?? '';
    }
}
