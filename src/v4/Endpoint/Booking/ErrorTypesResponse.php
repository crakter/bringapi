<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Booking;

/**
 * Response of GET https://api.bring.com/booking/api/errors
 * (DtoErrorTypeList): every error code the Booking API can return.
 */
final class ErrorTypesResponse
{
    /**
     * @param list<array{code: string, message: string, suffixable: bool}> $errorTypes
     *        suffixable: Bring may append details to the message
     * @param array<mixed, mixed> $raw
     */
    public function __construct(
        public readonly array $errorTypes,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $out = [];
        foreach (ResponseValue::listOfMaps($decoded['errorTypes'] ?? null) as $e) {
            $code = ResponseValue::string($e['code'] ?? null);
            if ($code === null) {
                continue;
            }
            $out[] = [
                'code' => $code,
                'message' => ResponseValue::string($e['message'] ?? null) ?? '',
                'suffixable' => ResponseValue::bool($e['suffixable'] ?? null) ?? false,
            ];
        }

        return new self($out, $decoded);
    }

    /** The documented message for an error code, e.g. "BOOK-INPUT-005". */
    public function messageFor(string $code): ?string
    {
        foreach ($this->errorTypes as $e) {
            if ($e['code'] === $code) {
                return $e['message'];
            }
        }

        return null;
    }
}
